/** Auto-dismiss flash messages (.mb-flash) after a short delay. */
document.addEventListener('DOMContentLoaded', () => {
	const DISPLAY_MS = 5000;
	const FADE_MS = 500;

	document.querySelectorAll('.mb-flash').forEach((flash) => {
		flash.style.transition = `opacity ${FADE_MS}ms`;
		setTimeout(() => {
			flash.style.opacity = '0';
			setTimeout(() => flash.remove(), FADE_MS);
		}, DISPLAY_MS);
	});
});
