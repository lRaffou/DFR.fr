document.querySelectorAll("source[data-album-thumbnail] + img").forEach(image => {
    const source = image.previousElementSibling;
    const restoreCover = () => {
        if (image.currentSrc === source.srcset) source.remove();
    };

    image.addEventListener("error", restoreCover);
    if (image.complete && image.naturalWidth === 0) restoreCover();
});

// Les fiches sont insérées après le chargement de la page.
document.addEventListener("click", event => {
    const preview = event.target.closest("[data-player-src]");
    if (!preview || preview.closest(".videoFeatureMedia") || event.defaultPrevented) return;
    if (event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
    event.preventDefault();

    const iframe = document.createElement("iframe");
    iframe.src = preview.dataset.playerSrc;
    iframe.title = preview.dataset.playerTitle;
    iframe.allow = preview.dataset.playerAllow;
    iframe.allowFullscreen = true;
    iframe.referrerPolicy = "strict-origin-when-cross-origin";
    const close = preview.closest(".homePlaylist")?.querySelector(".playlistClose");
    if (close) {
        close.hidden = false;
        close.addEventListener("click", () => {
            iframe.replaceWith(preview);
            close.hidden = true;
            preview.focus();
        }, { once: true });
    }
    preview.replaceWith(iframe);
    iframe.focus({ preventScroll: true });
});

// Un lecteur commun à la sélection et aux galeries de la page vidéos.
const videoCards = document.querySelectorAll(".videoCard");
const featuredVideo = document.querySelector(".videoFeatureMedia");
const videoPlayer = document.getElementById("videoPlayer");
const videoPlayerMedia = document.getElementById("videoPlayerMedia");
const videoPlayerTitle = document.getElementById("video-player-title");
const videoPlayerYoutube = document.getElementById("videoPlayerYoutube");
const videoPlayerClose = document.getElementById("videoPlayerClose");

if (videoPlayer && videoPlayerMedia && videoPlayerTitle && videoPlayerYoutube && videoPlayerClose) {
    let activePlayButton = null;

    function closeVideoPlayer() {
        videoPlayerMedia.replaceChildren();
        videoPlayer.hidden = true;
        videoPlayerYoutube.removeAttribute("href");
        activePlayButton?.focus({preventScroll: true});
        activePlayButton?.scrollIntoView({block: "center", behavior: "instant"});
        activePlayButton = null;
    }

    function showVideoPlayer(video, playButton) {
        const videoId = video.dataset.video;
        const title = video.dataset.title;
        const iframe = document.createElement("iframe");
        iframe.src = `https://www.youtube.com/embed/${videoId}?autoplay=1&playsinline=1`;
        iframe.title = title;
        iframe.allow = "accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share";
        iframe.referrerPolicy = "strict-origin-when-cross-origin";
        iframe.allowFullscreen = true;
        videoPlayerTitle.textContent = title;
        videoPlayerYoutube.href = `https://www.youtube.com/watch?v=${videoId}`;
        videoPlayerMedia.replaceChildren(iframe);
        activePlayButton = playButton;
        videoPlayer.hidden = false;
        videoPlayerClose.focus({preventScroll: true});
        videoPlayer.scrollIntoView({block: "start", behavior: "instant"});
    }

    videoCards.forEach(card => {
        card.addEventListener("click", event => {
            if (event.button !== 0 || event.target.closest("a")) return;
            showVideoPlayer(card, card.querySelector(".playButton"));
        });
    });

    featuredVideo?.querySelector(".youtubePreview")?.addEventListener("click", event => {
        if (event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        event.preventDefault();
        showVideoPlayer(featuredVideo, event.currentTarget);
    });

    videoPlayerClose.addEventListener("click", closeVideoPlayer);
    videoPlayer.addEventListener("keydown", event => {
        if (event.key === "Escape") closeVideoPlayer();
    });
}
