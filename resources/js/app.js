import arabicTranslations from '../../lang/ar.json';
import englishTranslations from '../../lang/en.json';
import frenchTranslations from '../../lang/fr.json';

document.documentElement.classList.add('has-js');

const dictionaries = {
    en: englishTranslations,
    fr: frenchTranslations,
    ar: arabicTranslations,
};
const currentLanguage = document.documentElement.lang;
const currentDictionary = dictionaries[currentLanguage] || dictionaries.en;

Object.keys(englishTranslations).forEach((key) => {
    if (!Object.prototype.hasOwnProperty.call(currentDictionary, key)) {
        console.warn(`Missing "${key}" translation for "${currentLanguage}". English text will be used.`);
    }
});

if ('IntersectionObserver' in window && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
    const revealObserver = new IntersectionObserver((entries, observer) => {
        entries.forEach((entry) => {
            if (entry.isIntersecting) {
                entry.target.classList.add('is-visible');
                observer.unobserve(entry.target);
            }
        });
    }, { threshold: 0.12 });

    document.querySelectorAll('.reveal').forEach((element) => revealObserver.observe(element));
} else {
    document.querySelectorAll('.reveal').forEach((element) => element.classList.add('is-visible'));
}

const routeSection = document.querySelector('#how-it-works');
const routeTrack = document.querySelector('#delivery-route');
const routeTruck = document.querySelector('#route-truck');

if (routeSection && routeTrack && routeTruck) {
    const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    if (prefersReducedMotion || !('IntersectionObserver' in window)) {
        routeTrack.style.setProperty('--route-progress', '100%');
    } else {
        let routeHasStarted = false;
        const routeObserver = new IntersectionObserver((entries) => {
            if (routeHasStarted || !entries.some((entry) => entry.isIntersecting)) {
                return;
            }

            routeHasStarted = true;
            routeObserver.disconnect();
            const startedAt = performance.now();
            const duration = 1500;

            const moveTruck = (timestamp) => {
                const progress = Math.min((timestamp - startedAt) / duration, 1);
                const easedProgress = progress < 0.5
                    ? 2 * progress * progress
                    : 1 - Math.pow(-2 * progress + 2, 2) / 2;

                routeTrack.style.setProperty('--route-progress', `${easedProgress * 100}%`);

                if (progress < 1) {
                    window.requestAnimationFrame(moveTruck);
                }
            };

            window.requestAnimationFrame(moveTruck);
        }, { threshold: 0.3 });

        routeObserver.observe(routeSection);
    }
}

const intro = document.querySelector('#allo-honda-intro');

if (intro && !document.documentElement.classList.contains('allo-intro-seen')) {
    const truck = intro.querySelector('#allo-honda-truck');
    const quote = intro.querySelector('#allo-honda-quote');
    const road = intro.querySelector('#allo-honda-road');
    const actions = intro.querySelector('#allo-honda-intro-actions');
    const enterButton = intro.querySelector('#allo-honda-enter');
    const skipButton = intro.querySelector('#allo-honda-skip');
    const wheels = [...intro.querySelectorAll('.truck-intro-wheel')];
    const dawn = intro.querySelector('.truck-intro-dawn');
    const dust = intro.querySelector('#allo-honda-dust');
    const streaks = intro.querySelector('#allo-honda-streaks');
    const stars = intro.querySelector('#allo-honda-stars');
    const duration = 7600;
    const isRtl = document.documentElement.dir === 'rtl';
    let finished = false;
    let closed = false;

    const random = (seed) => () => {
        seed |= 0;
        seed = seed + 0x6D2B79F5 | 0;
        let value = seed;
        value = Math.imul(value ^ value >>> 15, value | 1);
        value ^= value + Math.imul(value ^ value >>> 7, value | 61);

        return ((value ^ value >>> 14) >>> 0) / 4294967296;
    };

    const wrapCity = (content, height) => `<svg viewBox="0 0 3200 ${height}" preserveAspectRatio="xMinYMax meet" xmlns="http://www.w3.org/2000/svg"><g>${content}</g><g transform="translate(1600)">${content}</g></svg>`;

    const city = (seed, minHeight, maxHeight, fill, windowFill, windowChance, extra = '') => {
        const next = random(seed);
        let x = 0;
        let content = `<rect x="0" y="288" width="1600" height="12" fill="${fill}"/>`;

        while (x < 1600) {
            const width = 38 + next() * 74;
            const height = minHeight + next() * (maxHeight - minHeight);
            content += `<rect x="${x}" y="${300 - height}" width="${width}" height="${height}" fill="${fill}"/>`;

            if (windowFill) {
                for (let y = 300 - height + 12; y < 284; y += 17) {
                    for (let windowX = x + 7; windowX < x + width - 9; windowX += 15) {
                        if (next() < windowChance) {
                            content += `<rect x="${windowX}" y="${y}" width="5" height="7" fill="${windowFill}" opacity=".75"/>`;
                        }
                    }
                }
            }

            x += width + next() * 8;
        }

        return content + extra;
    };

    const nearCity = () => {
        const next = random(77);
        let content = '';
        let x = 60;

        while (x < 1600) {
            if (next() < .55) {
                content += `<path d="M${x},300Q${x + 10},230 ${x + 2},170" stroke="#050b14" stroke-width="7" fill="none" stroke-linecap="round"/>`;
                for (let angle = -70; angle <= 70; angle += 35) {
                    content += `<path d="M${x + 2},170Q${x + 2 + angle * .9},140 ${x + 2 + angle * 1.6},176" stroke="#050b14" stroke-width="5" fill="none" stroke-linecap="round"/>`;
                }
            } else {
                content += `<rect x="${x}" y="150" width="4" height="150" fill="#050b14"/><path d="M${x + 2},152h36" stroke="#050b14" stroke-width="4"/><circle cx="${x + 38}" cy="158" r="22" fill="#ffd9a0" opacity=".22"/><circle cx="${x + 38}" cy="156" r="4" fill="#ffe9c2"/>`;
            }

            x += 170 + next() * 190;
        }

        return `<rect x="0" y="292" width="1600" height="8" fill="#050b14"/>${content}`;
    };

    const setCity = (id, content, speed) => {
        const element = intro.querySelector(`#${id}`);
        element.innerHTML = content;

        return { element, svg: element.firstElementChild, speed };
    };

    const cityLayers = [
        setCity('allo-honda-far', wrapCity(city(5, 60, 140, '#1a3150', '#ffcf8a', .08, '<rect x="1090" y="30" width="26" height="270" fill="#1a3150"/><rect x="1084" y="30" width="38" height="12" fill="#1a3150"/><path d="M1089,30h28l-14,-34z" fill="#1a3150"/><rect x="1100" y="-48" width="3" height="20" fill="#1a3150"/>'), 300), .10),
        setCity('allo-honda-mid', wrapCity(city(11, 50, 170, '#102540', '#ffcf8a', .16), 300), .26),
        setCity('allo-honda-near', wrapCity(nearCity(), 300), .62),
    ];

    const nextRandom = random(3);
    stars.innerHTML = Array.from({ length: 45 }, () => `<circle cx="${nextRandom() * 100}%" cy="${nextRandom() * 100}%" r="${.5 + nextRandom()}" fill="#fff" opacity="${.3 + nextRandom() * .6}"/>`).join('');

    document.body.classList.add('truck-intro-body-lock');
    skipButton.focus({ preventScroll: true });

    const finishIntro = () => {
        if (finished) {
            return;
        }

        finished = true;
        dawn.style.opacity = '1';
        stars.style.opacity = '0';
        quote.style.setProperty('--intro-reveal', `${intro.clientWidth * 1.2}px`);
        enterButton.disabled = false;
        actions.classList.add('is-visible');
        enterButton.focus({ preventScroll: true });
    };

    const closeIntro = () => {
        if (closed) {
            return;
        }

        closed = true;
        try {
            sessionStorage.setItem('allo-honda-intro-seen', '1');
        } catch {
            // The intro still closes when session storage is disabled.
        }
        document.body.classList.remove('truck-intro-body-lock');
        intro.classList.add('is-hiding');
        document.dispatchEvent(new CustomEvent('allo-honda:intro-done'));
        window.setTimeout(() => intro.remove(), 850);
    };

    const animateTruck = () => {
        let start = null;

        const ease = (value) => value < .5
            ? 4 * value * value * value
            : 1 - Math.pow(-2 * value + 2, 3) / 2;

        const frame = (timestamp) => {
            if (closed) {
                return;
            }

            if (start === null) {
                start = timestamp;
            }

            const progress = Math.min((timestamp - start) / duration, 1);
            const distance = ease(progress);
            const viewportWidth = intro.clientWidth;
            const truckWidth = truck.offsetWidth;
            const travelLength = viewportWidth + truckWidth + 12;
            const position = isRtl
                ? viewportWidth - distance * travelLength
                : -truckWidth + distance * travelLength;
            const speed = Math.sin(Math.PI * progress);
            const bob = Math.sin(timestamp / 62) * 1.3 * speed;
            const pitch = Math.sin(timestamp / 140) * .22 * speed - (progress < .35 ? .6 * (1 - progress / .35) : 0);

            truck.style.transform = `translate3d(${position}px, ${bob}px, 0) rotate(${pitch}deg)${isRtl ? ' scaleX(-1)' : ''}`;
            const reveal = isRtl
                ? viewportWidth - position - truckWidth + 14
                : position + 14;
            quote.style.setProperty('--intro-reveal', `${Math.max(0, Math.min(viewportWidth * 1.2, reveal))}px`);

            const travelled = distance * (viewportWidth + truckWidth) * (isRtl ? -1 : 1);
            wheels.forEach((wheel) => {
                wheel.style.transform = `rotate(${travelled / 27 * 57.3}deg)`;
            });
            road.style.transform = `translateX(${-(travelled * 1.3 % 200)}px)`;
            dawn.style.opacity = String(distance);
            stars.style.opacity = String(.8 * (1 - distance));
            dust.style.opacity = String(speed * .9);
            streaks.style.opacity = String(Math.pow(speed, 2) * .55);
            cityLayers.forEach(({ element, svg, speed: layerSpeed }) => {
                const loopWidth = Math.max(svg.getBoundingClientRect().width / 2, 1);
                const offset = (distance * viewportWidth * 1.6 * layerSpeed * 3) % loopWidth;
                element.style.transform = `translate3d(${-offset}px, 0, 0)`;
            });

            if (progress < 1) {
                window.requestAnimationFrame(frame);
            } else {
                finishIntro();
            }
        };

        window.requestAnimationFrame(frame);
    };

    enterButton.addEventListener('click', closeIntro);
    skipButton.addEventListener('click', closeIntro);
    intro.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            closeIntro();
        }

        if (event.key === 'Tab') {
            const focusableButtons = [enterButton, skipButton].filter((button) => !button.disabled);
            const firstButton = focusableButtons[0];
            const lastButton = focusableButtons[focusableButtons.length - 1];

            if (event.shiftKey && document.activeElement === firstButton) {
                event.preventDefault();
                lastButton.focus();
            } else if (!event.shiftKey && document.activeElement === lastButton) {
                event.preventDefault();
                firstButton.focus();
            }
        }
    });

    window.requestAnimationFrame(() => intro.classList.add('is-open'));

    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        truck.hidden = true;
        finishIntro();
    } else {
        animateTruck();
    }
}
