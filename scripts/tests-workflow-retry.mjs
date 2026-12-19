import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import vm from 'node:vm';

const workflow = readFileSync(new URL('../.github/workflows/auto-retry.yml', import.meta.url), 'utf8');
const source = workflow.match(/\/\/ BEGIN automatic retry\r?\n([\s\S]*?)\r?\n\s*\/\/ END automatic retry/)?.[1];
assert.ok(source, 'Le contrôleur de relance doit être présent.');

const base = {
  id: 12345, workflow_id: 6789, path: '.github/workflows/site-health.yml',
  repository: { full_name: 'lRaffou/DFR.fr', private: false },
  head_repository: { full_name: 'lRaffou/DFR.fr' }, head_branch: 'main',
  event: 'schedule', status: 'completed', conclusion: 'failure', run_attempt: 1,
};
let checks = 0;

async function exercise({ before = base, after = before, postStatus = 201, getStatus = 200, env = {} } = {}) {
  const calls = [];
  const delays = [];
  const logs = [];
  let gets = 0;
  const process = { env: {
    GH_TOKEN: 'test-token-never-log', RETRY_REPOSITORY: 'lRaffou/DFR.fr',
    RETRY_DEFAULT_BRANCH: 'main', RETRY_RUN_ID: '12345', RETRY_WORKFLOW_ID: '6789', ...env,
  }, exitCode: 0 };
  const context = vm.createContext({
    process, AbortSignal,
    console: { log: value => logs.push(value), error: value => logs.push(value) },
    setTimeout: (callback, delay) => { delays.push(delay); callback(); },
    fetch: async (url, options) => {
      calls.push({ url, ...options });
      const status = options.method === 'POST' ? postStatus : getStatus;
      return { ok: status >= 200 && status < 300, status, json: async () => ++gets === 1 ? before : after };
    },
  });
  await new vm.Script(`(async () => { ${source}\n })()`).runInContext(context);
  assert.ok(logs.every(line => !line.includes('test-token-never-log')), 'Le jeton ne doit jamais être journalisé.');
  assert.ok(calls.every(call => call.url.startsWith('https://api.github.com/repos/lRaffou/DFR.fr/actions/runs/12345')));
  assert.ok(calls.every(call => call.redirect === 'error'), 'Aucune redirection avec le jeton.');
  return { calls, delays, logs, exit: process.exitCode, posts: calls.filter(call => call.method === 'POST') };
}

for (const path of ['.github/workflows/site-health.yml', '.github/workflows/shotgun-events.yml']) {
  for (const conclusion of ['failure', 'timed_out']) {
    const result = await exercise({ before: { ...base, path, conclusion } });
    assert.equal(result.exit, 0);
    assert.equal(result.posts.length, 1);
    assert.equal(result.posts[0].url, 'https://api.github.com/repos/lRaffou/DFR.fr/actions/runs/12345/rerun-failed-jobs');
    assert.deepEqual(result.delays, [120000]);
    assert.equal(result.calls.length, 3, 'Deux lectures puis une seule demande.');
    checks++;
  }
}

for (const change of [
  { run_attempt: 2 }, { run_attempt: 3 }, { status: 'in_progress' }, { status: 'queued' },
  { conclusion: 'success' }, { conclusion: 'cancelled' }, { conclusion: 'skipped' },
  { conclusion: 'action_required' }, { head_branch: 'test' }, { path: '.github/workflows/other.yml' },
  { event: 'pull_request' }, { workflow_id: 999 }, { id: 999 },
  { repository: { full_name: 'other/DFR.fr', private: false } },
  { repository: { full_name: 'lRaffou/DFR.fr', private: true } },
  { head_repository: { full_name: 'other/DFR.fr' } }, { head_repository: null },
]) {
  const result = await exercise({ before: { ...base, ...change } });
  assert.equal(result.posts.length, 0, 'Une exécution non autorisée ne doit pas être relancée.');
  assert.equal(result.delays.length, 0);
  assert.equal(result.exit, 0);
  checks++;
}

for (const change of [{ run_attempt: 2 }, { run_attempt: 2, conclusion: 'failure' },
  { status: 'queued' }, { status: 'in_progress' }, { conclusion: 'success' },
  { repository: { full_name: 'lRaffou/DFR.fr', private: true } }]) {
  const result = await exercise({ after: { ...base, ...change } });
  assert.equal(result.posts.length, 0, 'Une relance manuelle ou un résultat modifié annule la demande automatique.');
  assert.deepEqual(result.delays, [120000]);
  checks++;
}

for (const postStatus of [200, 202, 403]) {
  const denied = await exercise({ postStatus });
  assert.equal(denied.exit, 1);
  assert.equal(denied.posts.length, 1, 'Une réponse inattendue ne doit pas déclencher une boucle.');
  assert.ok(!denied.logs.some(line => line.includes('Relance automatique demandée')));
  checks++;
}

const unreadable = await exercise({ getStatus: 403 });
assert.equal(unreadable.exit, 1);
assert.equal(unreadable.posts.length, 0);
checks++;

const invalid = await exercise({ env: { RETRY_RUN_ID: '../other' } });
assert.equal(invalid.exit, 1);
assert.equal(invalid.calls.length, 0);
checks++;

console.log(`${checks} scénarios de relance automatique réussis.`);
