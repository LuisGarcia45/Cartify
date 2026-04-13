export function initWelcomePage() {
	const carousels = document.querySelectorAll('[data-welcome-carousel]');

	carousels.forEach((carousel) => {
		if (carousel.dataset.welcomeInitialized === 'true') {
			return;
		}

		const slides = Array.from(carousel.querySelectorAll('[data-carousel-slide]'));
		const dots = Array.from(carousel.querySelectorAll('[data-carousel-dot]'));
		const prevButton = carousel.querySelector('[data-carousel-prev]');
		const nextButton = carousel.querySelector('[data-carousel-next]');

		if (slides.length === 0) {
			return;
		}

		let currentIndex = 0;
		let intervalId = null;

		const render = (index) => {
			currentIndex = (index + slides.length) % slides.length;

			slides.forEach((slide, slideIndex) => {
				const isActive = slideIndex === currentIndex;

				slide.classList.toggle('is-active', isActive);
				slide.classList.toggle('z-10', isActive);
				slide.classList.toggle('z-0', !isActive);
				slide.setAttribute('aria-hidden', isActive ? 'false' : 'true');
			});

			dots.forEach((dot, dotIndex) => {
				const isActive = dotIndex === currentIndex;
				dot.classList.toggle('w-8', isActive);
				dot.classList.toggle('w-2.5', !isActive);
				dot.classList.toggle('bg-blue-700', isActive);
				dot.classList.toggle('bg-blue-200', !isActive);
			});
		};

		const start = () => {
			if (intervalId !== null) {
				return;
			}

			intervalId = window.setInterval(() => {
				render(currentIndex + 1);
			}, 5600);
		};

		const stop = () => {
			if (intervalId === null) {
				return;
			}

			window.clearInterval(intervalId);
			intervalId = null;
		};

		prevButton?.addEventListener('click', () => {
			stop();
			render(currentIndex - 1);
			start();
		});

		nextButton?.addEventListener('click', () => {
			stop();
			render(currentIndex + 1);
			start();
		});

		dots.forEach((dot, dotIndex) => {
			dot.addEventListener('click', () => {
				stop();
				render(dotIndex);
				start();
			});
		});

		carousel.addEventListener('mouseenter', stop);
		carousel.addEventListener('mouseleave', start);
		carousel.addEventListener('focusin', stop);
		carousel.addEventListener('focusout', start);

		render(0);
		start();
		carousel.dataset.welcomeInitialized = 'true';
	});
}