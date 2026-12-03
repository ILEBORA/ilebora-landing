// =====================================================
// 1. LIGHT & DARK MODE
// =====================================================

const themeToggleBtn = document.getElementById('theme-toggle');

if (themeToggleBtn) {

    const themeIcon = themeToggleBtn.querySelector('i');

    const currentTheme =
        localStorage.getItem('theme') || 'dark';

    document.documentElement.setAttribute(
        'data-theme',
        currentTheme
    );

    updateThemeIcon(currentTheme);


    themeToggleBtn.addEventListener('click', () => {

        const theme =
            document.documentElement.getAttribute('data-theme');

        const newTheme =
            theme === 'dark' ? 'light' : 'dark';

        document.documentElement.setAttribute(
            'data-theme',
            newTheme
        );

        localStorage.setItem('theme', newTheme);

        updateThemeIcon(newTheme);

    });


    function updateThemeIcon(theme) {

        themeIcon.className =
            theme === 'light'
                ? 'fa-solid fa-sun'
                : 'fa-solid fa-moon';

    }

}


// =====================================================
// 2. HOME IMAGE GRAPHIC CAROUSEL
// =====================================================
// Only initialise if the slider exists on this page.
// =====================================================

const slides = document.querySelectorAll('.slide');
const prevBtn = document.getElementById('slider-prev');
const nextBtn = document.getElementById('slider-next');

if (
    slides.length > 0 &&
    prevBtn &&
    nextBtn
) {

    let currentSlideIdx = 0;
    let sliderAutoplayInterval;


    function showSlide(index) {

        slides[currentSlideIdx]
            .classList.remove('active');

        currentSlideIdx =
            (index + slides.length) % slides.length;

        slides[currentSlideIdx]
            .classList.add('active');

    }


    prevBtn.addEventListener('click', () => {

        showSlide(currentSlideIdx - 1);
        resetAutoplay();

    });


    nextBtn.addEventListener('click', () => {

        showSlide(currentSlideIdx + 1);
        resetAutoplay();

    });


    function startAutoplay() {

        sliderAutoplayInterval = setInterval(() => {

            showSlide(currentSlideIdx + 1);

        }, 5000);

    }


    function resetAutoplay() {

        clearInterval(sliderAutoplayInterval);
        startAutoplay();

    }


    // Initialise home slider
    startAutoplay();

}


// =====================================================
// 3. RESPONSIVE MOBILE NAVIGATION
// =====================================================

const mobileMenuBtn =
    document.getElementById('mobile-menu-btn');

const navMenu =
    document.getElementById('nav-menu');


if (
    mobileMenuBtn &&
    navMenu
) {

    const toggleIcon =
        mobileMenuBtn.querySelector('i');

    const navLinks =
        document.querySelectorAll('.nav-links a');


    function toggleMenu(forceState = null) {

        const isOpen =
            forceState !== null
                ? forceState
                : !navMenu.classList.contains('active');


        navMenu.classList.toggle(
            'active',
            isOpen
        );


        if (toggleIcon) {

            toggleIcon.className =
                isOpen
                    ? 'fa-solid fa-xmark'
                    : 'fa-solid fa-bars';

        }


        mobileMenuBtn.setAttribute(
            'aria-expanded',
            isOpen
        );

    }


    mobileMenuBtn.addEventListener(
        'click',
        () => toggleMenu()
    );


    navLinks.forEach(link => {

        link.addEventListener('click', () => {

            toggleMenu(false);

        });

    });


    document.addEventListener('click', event => {

        if (
            navMenu.classList.contains('active') &&
            !navMenu.contains(event.target) &&
            !mobileMenuBtn.contains(event.target)
        ) {

            toggleMenu(false);

        }

    });

}


// =====================================================
// ACTIVE PAGE NAVIGATION
// =====================================================

function setActiveNavigation() {

    const activePage =
        document.body.dataset.page || 'home';

    document
        .querySelectorAll('[data-page]')
        .forEach(link => {

            link.classList.toggle(
                'active',
                link.dataset.page === activePage
            );

        });
}

setActiveNavigation();


// =====================================================
// 5. LIVE COUNTERS
// =====================================================

const counters =
    document.querySelectorAll('.counter-number');


if (counters.length > 0) {

    const speed = 100;


    const startCounters = () => {

        counters.forEach(counter => {

            const target =
                +counter.getAttribute('data-target');


            const isPercentage =
                counter.innerText.includes('%') ||
                counter.getAttribute('data-target') === '99';


            const updateCount = () => {

                const current =
                    +counter.innerText.replace('%', '');


                const increment =
                    Math.ceil(target / speed);


                if (current < target) {

                    const nextValue =
                        current + increment;


                    const finalValue =
                        nextValue > target
                            ? target
                            : nextValue;


                    counter.innerText =
                        isPercentage
                            ? finalValue + '%'
                            : finalValue;


                    setTimeout(
                        updateCount,
                        20
                    );

                } else {

                    counter.innerText =
                        isPercentage
                            ? target + '%'
                            : target;

                }

            };


            updateCount();

        });

    };


    window.addEventListener(
        'DOMContentLoaded',
        () => {
            setTimeout(
                startCounters,
                1000
            );
        }
    );

}

// =====================================================
// CONTACT FORM
// =====================================================

const contactForm =
    document.getElementById('contact-form');


if (contactForm) {

    const submitButton =
        document.getElementById('contact-submit');

    const status =
        document.getElementById('contact-form-status');


    contactForm.addEventListener(
        'submit',
        async function (event) {

            event.preventDefault();


            status.textContent = '';
            status.className = 'form-status';


            submitButton.disabled = true;
            submitButton.classList.add('loading');


            try {

                const response =
                    await fetch(
                        contactForm.action,
                        {
                            method: 'POST',

                            headers: {
                                'X-Requested-With':
                                    'XMLHttpRequest',

                                'Accept':
                                    'application/json'
                            },

                            body:
                                new FormData(contactForm)
                        }
                    );


                const data =
                    await response.json();


                if (!response.ok || !data.success) {

                    throw new Error(
                        data.message ||
                        'Unable to send your message.'
                    );

                }


                status.textContent =
                    data.message ||
                    'Message sent successfully.';

                status.classList.add('success');


                contactForm.reset();


            } catch (error) {

                console.error(
                    'Contact form error:',
                    error
                );


                status.textContent =
                    error.message ||
                    'Something went wrong. Please try again.';

                status.classList.add('error');


            } finally {

                submitButton.disabled = false;

                submitButton.classList.remove(
                    'loading'
                );

            }

        }
    );

}

// =====================================================
// PWA SERVICE WORKER
// =====================================================

if ('serviceWorker' in navigator) {

    window.addEventListener('load', () => {

        navigator.serviceWorker
            .register('./sw.js')
            .then(registration => {

                console.log(
                    '[PWA] Service worker registered:',
                    registration.scope
                );

            })
            .catch(error => {

                console.error(
                    '[PWA] Service worker registration failed:',
                    error
                );

            });

    });

}