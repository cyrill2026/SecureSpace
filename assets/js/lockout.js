
document.addEventListener("DOMContentLoaded", () => {
    const countdown = document.getElementById("lockout-countdown");

    if (!countdown) return;

    let remaining = Number(countdown.dataset.remaining);

    const timer = setInterval(() => {
        remaining = Math.max(0, remaining - 1);
        countdown.textContent = remaining;

        if (remaining === 0) {
            clearInterval(timer);
            window.location.reload();
        }
    }, 1000);
});
