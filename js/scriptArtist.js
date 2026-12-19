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

    function createArtistDetails(artistId, slug) {
        const artist = artistData[artistId];
        const externalLinks = (links) => links.map(({label, href}) =>
            `<a href="${escapeHtml(href)}" target="_blank" rel="noopener noreferrer">${escapeHtml(label)}</a>`
        ).join("");
        const name = escapeHtml(artist.name);
        const catalogueLink = `<a href="/controller/album.php?artiste=${encodeURIComponent(slug)}#catalog">Toutes ses sorties</a>`;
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
                                ${artist.social_youtube ? `<a href="${escapeHtml(artist.social_youtube)}" class="socialLink" target="_blank" rel="noopener noreferrer" aria-label="${name} sur YouTube"><i class="fab fa-youtube" aria-hidden="true"></i></a>` : ""}
                                ${
                                    artist.social_spotify
                                        ? `
                                    <a href="${escapeHtml(artist.social_spotify)}"
                                    class="socialLink" target="_blank" rel="noopener noreferrer" aria-label="${name} sur Spotify"><i class="fab fa-spotify" aria-hidden="true"></i></a>
                                `
                                        : ""
                                }
                                <a href="${escapeHtml(artist.social_instagram)}"
                                class="socialLink" target="_blank" rel="noopener noreferrer" aria-label="${name} sur Instagram"><i class="fab fa-instagram" aria-hidden="true"></i></a>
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

                ${artist.spotify || artist.release ? `
                    <div class="artistMusic">
                        <h3>Écouter</h3>
                        ${artist.release ? `
                        <div class="artistRelease">
                            <img src="${escapeHtml(artist.release.cover)}" alt="Pochette de ${escapeHtml(artist.release.title)}" width="320" height="320" loading="lazy">
                            <div>
                                <h4>${escapeHtml(artist.release.title)}</h4>
                                <div class="artistTextLinks">${externalLinks(artist.release.links)}${catalogueLink}</div>
                            </div>
                        </div>` : `<p class="artistTextLinks">${catalogueLink}</p>`}
                        ${artist.spotify ? `
                            <iframe style="border-radius:12px" src="${escapeHtml(artist.spotify)}" title="Écouter ${name} sur Spotify" width="100%" height="152" frameborder="0" allow="autoplay; clipboard-write; encrypted-media; fullscreen; picture-in-picture" loading="lazy"></iframe>
                        ` : ""}
                    </div>` : ""}

                ${artist.moreLinks ? `
                    <div class="artistBio">
                        <h3>À découvrir</h3>
                        <div class="artistTextLinks">${externalLinks(artist.moreLinks)}</div>
                    </div>` : ""}

                ${artist.booking ? `
                    <div class="artistBio">
                        <h3>Contact programmation</h3>
                        <div class="artistTextLinks"><a href="mailto:${escapeHtml(artist.booking)}" aria-haspopup="dialog">${escapeHtml(artist.booking)}</a></div>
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
    modal.addEventListener("click", function (event) {
        if (event.target === modal) closeArtistModal();
    });
    modal.addEventListener("close", () => {
        if (!modal.open) closeArtistModal();
    });
    window.addEventListener("popstate", syncArtistModalFromUrl);
    syncArtistModalFromUrl();
});
