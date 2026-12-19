// Gestion ouverture et remplissage modale artistes
document.addEventListener("DOMContentLoaded", function () {
    const artistLinks = document.querySelectorAll("a[data-artist-modal]");
    const modal = document.getElementById("artistModal");
    const closeModal = modal?.querySelector(".closeModal");
    const artistDetailsContainer = document.getElementById(
        "artistDetailsContainer"
    );
    const artistDataElement = document.getElementById("artistData");
    const publicProfile = document.getElementById("artistPublicProfile");

    if (typeof modal?.showModal !== "function" || !closeModal || !artistDetailsContainer || !artistDataElement) return;

    const artistData = JSON.parse(artistDataElement.textContent);
    const htmlEntities = {"&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;"};
    const escapeHtml = (value) => value.replace(/[&<>"']/g, (character) => htmlEntities[character]);
    const sharePage = modal.dataset.artistSharePage;
    const slugForCard = (card) => new URL(card.href).searchParams.get("artiste");
    const cardsBySlug = new Map(Array.from(artistLinks, (card) => [slugForCard(card), card]));
    let activeCard = null;

    // L'accueil avance uniquement sur demande. Garder la bonne photo sous la fiche,
    // y compris lors d'un accès direct ou d'un retour dans l'historique.
    const controls = document.querySelector(".homeControls");
    const portraits = Array.from(document.querySelectorAll(".homeArtistFeature"));
    function selectPortrait(current) {
        portraits.forEach(portrait => { portrait.hidden = portrait !== current; });
    }

    if (controls && portraits.length > 1) {
        controls.hidden = false;
        controls.querySelectorAll("button[data-step]").forEach(button => {
            button.addEventListener("click", () => {
                const index = portraits.findIndex(portrait => !portrait.hidden);
                selectPortrait(portraits[(index + Number(button.dataset.step) + portraits.length) % portraits.length]);
            });
        });
    }

    function hideArtistModal() {
        if (!activeCard) return;
        const previousCard = activeCard;
        activeCard = null;
        modal.close();
        document.body.classList.remove("modalOpen");
        artistDetailsContainer.innerHTML = "";
        previousCard.focus({preventScroll: true});
    }

    function closeArtistModal() {
        if (!activeCard) return;
        if (history.state?.dfrArtistModal === true) {
            hideArtistModal();
            history.back();
        } else {
            const url = new URL(window.location.href);
            url.searchParams.delete("artiste");
            history.replaceState(history.state, "", url);
            hideArtistModal();
        }
    }

    function showArtistModal(card) {
        const artistId = card.dataset.artist;
        if (portraits.includes(card)) selectPortrait(card);
        activeCard = card;
        artistDetailsContainer.innerHTML = createArtistDetails(artistId, slugForCard(card));
        if (publicProfile) publicProfile.hidden = true;
        if (!modal.open) modal.showModal();
        modal.scrollTop = 0;
        modal.classList.remove("artistScrolled");
        document.body.classList.add("modalOpen");
        closeModal.focus({preventScroll: true});

        const shareUrl = new URL(sharePage);
        shareUrl.searchParams.set("artiste", slugForCard(card));
        const copyButton = modal.querySelector(".artistShareButton");
        const shareInput = modal.querySelector(".artistShareInput");
        const shareStatus = modal.querySelector(".artistShareStatus");
        copyButton.addEventListener("click", async () => {
            try {
                await navigator.clipboard.writeText(shareUrl.href);
                shareStatus.textContent = "Lien copié.";
            } catch {
                shareInput.value = shareUrl.href;
                shareInput.hidden = false;
                shareInput.focus();
                shareInput.select();
                shareStatus.textContent = "Sélectionne et copie le lien.";
            }
        });
    }

    function syncArtistModalFromUrl() {
        const slug = new URL(window.location.href).searchParams.get("artiste");
        const card = cardsBySlug.get(slug);
        if (card) {
            showArtistModal(card);
        } else {
            hideArtistModal();
        }
    }

    const brands = new Map([
        ["YouTube", "fa-youtube"], ["Spotify", "fa-spotify"], ["Apple Music", "fa-apple"],
        ["Instagram", "fa-instagram"], ["Facebook", "fa-facebook"], ["SoundCloud", "fa-soundcloud"]
    ]);

    function brandIcon(label) {
        const icon = brands.get(label);
        return icon ? `<i class="fab ${icon}" aria-hidden="true"></i>` : "";
    }

    function artistMusic(artist, slug) {
        const {release, spotify} = artist;
        if (!release && !spotify) return "";
        const title = escapeHtml(release?.title ?? artist.name);
        const cover = release ? `<img src="${escapeHtml(release.cover)}" alt="" width="152" height="152" loading="lazy">` : "";
        const links = (release?.links ?? []).map(({label, href}) => `
            <a href="${escapeHtml(href)}" target="_blank" rel="noopener noreferrer"
                aria-label="${escapeHtml(label)} — ${title}">${brandIcon(label)}${escapeHtml(label)}</a>
        `).join("");
        return `
            <div class="artistMusic">
                <div class="artistMusicHeading">
                    <h3>Écouter</h3>
                    <a href="/controller/album.php?artiste=${encodeURIComponent(slug)}#catalog">Toutes ses sorties <i class="fas fa-arrow-right" aria-hidden="true"></i></a>
                </div>
                <div class="artistRelease">
                    ${spotify ? `
                        <button type="button" class="artistListen"
                            aria-label="${title} — Ouvrir le lecteur Spotify"
                            data-player-src="${escapeHtml(spotify)}"
                            data-player-title="${title} sur Spotify"
                            data-player-allow="autoplay; clipboard-write; encrypted-media; fullscreen; picture-in-picture">
                            ${cover}
                            <span>
                                <span class="artistReleaseTitle">${title}</span>
                                <span class="artistListenAction"><i class="fas fa-play" aria-hidden="true"></i> Ouvrir le lecteur</span>
                            </span>
                        </button>` : `
                        <div class="artistListen">${cover}<h4 class="artistReleaseTitle">${title}</h4></div>`}
                    ${links ? `<div class="artistPlatforms">${links}</div>` : ""}
                </div>
            </div>`;
    }

    function createArtistDetails(artistId, slug) {
        const artist = artistData[artistId];
        const name = escapeHtml(artist.name);
        const social = [
            {label: "YouTube", href: artist.social_youtube},
            {label: "Spotify", href: artist.social_spotify},
            {label: "Instagram", href: artist.social_instagram}
        ];
        const projects = [];
        for (const link of artist.moreLinks ?? []) {
            if (brands.has(link.label)) social.push(link);
            else projects.push(link);
        }
        return `
            <div class="artistDetails" data-artist="${escapeHtml(artistId)}">
                <div class="artistHeader">
                    <div class="artistProfile">
                        <div class="artistPortrait">
                            <img src="${escapeHtml(artist.image)}" alt="${name}">
                        </div>
                        <div class="artistTitle">
                            <h2 id="artist-dialog-name">${name}</h2>
                            <p>${escapeHtml(artist.role)}</p>
                            <div class="artistGenres">
                                ${artist.genres.map((genre) => `<span class="artistGenre">${escapeHtml(genre)}</span>`).join("")}
                            </div>
                            <div class="social_artist">
                                ${social.filter(link => link.href).map(({label, href}) => `
                                    <a href="${escapeHtml(href)}" class="socialLink" target="_blank" rel="noopener noreferrer"
                                        aria-label="${name} sur ${escapeHtml(label)}">${brandIcon(label)}</a>`).join("")}
                            </div>
                            <div class="artistShare">
                                <button type="button" class="artistShareButton">Copier le lien</button>
                                <span class="artistShareStatus" role="status"></span>
                                <input class="artistShareInput" type="text" inputmode="url" readonly hidden aria-label="Lien direct de la fiche">
                            </div>
                        </div>
                    </div>
                </div>

                <div class="artistBio">
                    <h3>Biographie</h3>
                    ${artist.bio.map((p) => `<p>${escapeHtml(p)}</p>`).join("")}
                </div>

                ${artistMusic(artist, slug)}

                ${projects.length ? `
                    <div class="artistResources">
                        <h3>À découvrir</h3>
                        <div class="artistTextLinks">
                            ${projects.map(({label, href}) => `
                                <a href="${escapeHtml(href)}" target="_blank" rel="noopener noreferrer">
                                    ${escapeHtml(label)} <i class="fas fa-arrow-up-right-from-square" aria-hidden="true"></i>
                                </a>`).join("")}
                        </div>
                    </div>` : ""}

                ${artist.booking ? `
                    <div class="artistResources">
                        <h3>Booking</h3>
                        <a class="artistBooking" href="mailto:${escapeHtml(artist.booking)}" aria-haspopup="dialog">
                            <i class="fas fa-envelope" aria-hidden="true"></i> ${escapeHtml(artist.booking)}
                        </a>
                    </div>` : ""}

                ${artist.gallery.length ? `<div class="artistGallery">
                    <h3>Galerie</h3>
                    <div class="galleryGrid">
                        ${artist.gallery
                            .map(
                                ({src, position = "center", ratio = "1"}) => `
                                    <div class="galleryItem" style="--gallery-photo-position: ${escapeHtml(position)}; --gallery-photo-ratio: ${escapeHtml(ratio)}">
                                        <img src="${escapeHtml(src)}" alt="${name}" loading="lazy" decoding="async">
                                    </div>`
                            )
                            .join("")}
                    </div>
                </div>` : ""}
            </div>
        `;
    }

    artistLinks.forEach((card) => {
        card.addEventListener("click", (event) => {
            if (event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
            event.preventDefault();
            const url = new URL(window.location.href);
            url.searchParams.set("artiste", slugForCard(card));
            history.pushState({dfrArtistModal: true}, "", url);
            syncArtistModalFromUrl();
        });
        card.addEventListener("keydown", (event) => {
            if (event.key === " ") {
                event.preventDefault();
                card.click();
            }
        });
    });

    closeModal.addEventListener("click", closeArtistModal);
    modal.addEventListener("scroll", () => {
        modal.classList.toggle("artistScrolled", modal.scrollTop > 72);
    });
    modal.addEventListener("click", function (event) {
        if (event.target === modal) closeArtistModal();
    });
    modal.addEventListener("close", () => {
        if (!modal.open) closeArtistModal();
    });
    window.addEventListener("popstate", syncArtistModalFromUrl);
    syncArtistModalFromUrl();
});
