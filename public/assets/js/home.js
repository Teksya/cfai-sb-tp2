const reducedMotion = matchMedia('(prefers-reduced-motion: reduce)').matches;
const sleep = (milliseconds) => new Promise((resolve) => setTimeout(resolve, milliseconds));

const consoleBox = document.querySelector('[data-console]');

if (consoleBox && !reducedMotion) {
    const lines = [...consoleBox.querySelectorAll('[data-line]')];
    const texts = lines.map((line) => line.querySelector('[data-text]').textContent);

    (async () => {
        while (true) {
            lines.forEach((line) => line.classList.add('invisible'));

            for (const [index, line] of lines.entries()) {
                const text = line.querySelector('[data-text]');
                text.textContent = '';
                line.classList.remove('invisible');

                for (const character of texts[index]) {
                    text.textContent += character;
                    await sleep(22);
                }

                await sleep(500);
            }

            await sleep(5000);
        }
    })();

    setInterval(() => {
        consoleBox.querySelectorAll('[data-stat]').forEach((stat) => {
            const [min, max] = stat.dataset.stat.split('-').map(Number);
            stat.textContent = Math.round(min + Math.random() * (max - min));
        });
    }, 1500);
}

const counterObserver = new IntersectionObserver((entries) => {
    entries.filter((entry) => entry.isIntersecting).forEach(({ target }) => {
        counterObserver.unobserve(target);
        const end = Number(target.dataset.count);
        const start = performance.now();

        const tick = (now) => {
            const progress = Math.min(1, (now - start) / 1200);
            target.textContent = Math.round(end * (1 - (1 - progress) ** 3));

            if (progress < 1) {
                requestAnimationFrame(tick);
            }
        };

        requestAnimationFrame(tick);
    });
});

if (!reducedMotion) {
    document.querySelectorAll('[data-count]').forEach((counter) => counterObserver.observe(counter));
}

const street = document.querySelector('[data-street]');

if (street) {
    // Scène isométrique en basse résolution, agrandie en CSS (image-rendering: pixelated) pour l'effet pixel art.
    const canvas = street.querySelector('[data-street-canvas]');
    const context = canvas.getContext('2d');
    const WIDTH = canvas.width;
    const HEIGHT = canvas.height;
    const SCALE = 1.3;
    const ORIGIN_X = 67;
    const ORIGIN_Y = 37;
    const DISCO_COLORS = ['#a78bfa', '#34d399', '#3d7bfd', '#f5a524', '#fb7185'];
    const LOTS = [[0.5, 19.5], [21, 40], [41.5, 59.5]];

    const PALETTES = {
        night: {
            skyTop: '#04060c', skyBottom: '#121829', ground: '#1b2232', groundLeft: '#121722', groundRight: '#0b0f17',
            sidewalk: '#2a3040', road: '#141821', roadLine: '#3b4152', path: '#30364a',
            door: '#110e0c', knob: '#c9a24f', frame: '#4a5068', window: '#0d1018', windowLit: '#f5c46b',
            step: ['#3a4050', '#2a2f3c', '#4a5163'], bush: ['#1c3a2a', '#15291f', '#24493a'],
            lamp: '#f5c46b', pole: '#3a3f4f', silhouette: '#120d1c',
            disco: ['#2e2150', '#173d32', '#1b2a56', '#47341a', '#4a1f2a'], streaks: ['#a78bfa', '#3d7bfd', '#fb7185'],
        },
        day: {
            skyTop: '#5fb0ff', skyBottom: '#d9edff', ground: '#86b86f', groundLeft: '#6a9a55', groundRight: '#557f44',
            sidewalk: '#d9dce2', road: '#5f6675', roadLine: '#f1f3f6', path: '#c9bfae',
            door: '#6b4a2f', knob: '#d4a017', frame: '#f4f1ea', window: '#a7d6ff', windowLit: '#a7d6ff',
            step: ['#b8b2a7', '#9c968c', '#d1ccc2'], bush: ['#4f8a3c', '#3f7030', '#62a14b'],
            lamp: '#c3c8d0', pole: '#8a909c', silhouette: '#3b3440',
            disco: ['#5b4a8a', '#2f6b58', '#344c8f', '#7a5a2a', '#7d3a48'], streaks: ['#ffffff'],
        },
    };

    const WALLS = [
        { night: ['#3b4358', '#2a3041'], day: ['#e8d8bc', '#cbb99c'] },
        { night: ['#433a55', '#30293e'], day: ['#dccbe8', '#bfaccc'] },
        { night: ['#34504a', '#253a35'], day: ['#cbe3d4', '#adc8b8'] },
        { night: ['#4f3b36', '#3a2a26'], day: ['#f0c9b5', '#d6ad98'] },
        { night: ['#3a4a5e', '#2a3646'], day: ['#c7dbef', '#a8c0d8'] },
        { night: ['#4d4a3a', '#38362a'], day: ['#f2e6a8', '#d6c98c'] },
    ];

    const ROOFS = [
        { night: ['#1a1f2e', '#141824'], day: ['#a35f46', '#8a4c38'] },
        { night: ['#1c1b26', '#15141d'], day: ['#56606e', '#465060'] },
        { night: ['#221a1c', '#1a1416'], day: ['#7c3f2c', '#653222'] },
        { night: ['#172028', '#11181e'], day: ['#3f6680', '#33536a'] },
    ];

    const random = (min, max) => min + Math.random() * (max - min);
    const shuffle = (list) => [...list].sort(() => Math.random() - 0.5);

    const createHouse = ([start, end], walls, roof) => {
        const width = Math.round(random(14, end - start));
        const depth = Math.round(random(11, 15));
        const height = Math.round(random(13, 21));
        const x = start + Math.round(random(0, end - start - width));
        const y = 16.5 - depth;
        const doorX = x + width / 2 - 1.5;
        const floors = height >= 20 ? 2 : 1;
        const frontColumns = width >= 18 ? 3 : 2;
        const sideColumns = depth >= 14 ? 2 : 1;
        const panes = [];

        for (let floor = 0; floor < floors; floor++) {
            const z = 4 + floor * 9;

            for (let column = 0; column < frontColumns; column++) {
                if (floor > 0 || frontColumns === 2 || column !== 1) {
                    panes.push({ side: false, a: x + ((column + 0.5) * width) / frontColumns - 1.75, z });
                }
            }

            for (let column = 0; column < sideColumns; column++) {
                panes.push({ side: true, a: y + ((column + 0.5) * depth) / sideColumns - 1.75, z });
            }
        }

        panes.forEach((pane, index) => {
            pane.lit = Math.random() < 0.6;
            pane.offset = index;
            pane.specks = Array.from({ length: 3 }, () => ({ phase: random(0, 10), height: random(1, 4) }));
        });

        const litPanes = panes.filter((pane) => pane.lit);

        if (litPanes.length > 0) {
            litPanes[Math.floor(Math.random() * litPanes.length)].resident = true;
        }

        const bushes = [x + 0.5, doorX + 4]
            .filter(() => Math.random() < 0.7)
            .filter((bushX) => bushX + 2 <= x + width);

        return {
            x, y, width, depth, height, doorX, panes, bushes, walls, roof,
            roofHeight: Math.round(random(7, 10)),
            chimney: [x + random(2, width - 4), y + random(1, depth / 2 - 3)],
            level: 0,
        };
    };

    const wallColors = shuffle(WALLS);
    const roofColors = shuffle(ROOFS);
    const houses = LOTS.map((lot, index) => createHouse(lot, wallColors[index], roofColors[index]));

    const meters = [...street.querySelectorAll('[data-meter]')].map((element) => ({
        element,
        limit: Number(element.dataset.limit),
        load: 5,
        history: Array(36).fill(5),
    }));

    const stars = Array.from({ length: 60 }, () => ({
        x: Math.floor(Math.random() * WIDTH),
        y: Math.floor(Math.random() * HEIGHT * 0.6),
        phase: Math.random() * 6,
    }));

    const streaks = Array.from({ length: 30 }, () => ({
        x: Math.random() * WIDTH,
        y: Math.floor(Math.random() * HEIGHT),
        length: 10 + Math.random() * 40,
        speed: 10 + Math.random() * 30,
        alpha: 0.2 + Math.random() * 0.45,
        shade: Math.floor(Math.random() * 3),
    }));

    let party = 1;
    let seconds = 0;
    let lastMove = 0;
    let lastSample = 0;
    let previousFrame = 0;
    let running = false;
    let visible = false;

    const project = (x, y, z = 0) => [ORIGIN_X + (x - y) * 2 * SCALE, ORIGIN_Y + (x + y - z) * SCALE];

    const rect = (x, y, width, height, color) => {
        context.fillStyle = color;
        context.fillRect(Math.round(x), Math.round(y), width, height);
    };

    // Remplissage ligne par ligne plutôt que fill() : les bords restent nets, sans anticrénelage.
    const polygon = (points, color) => {
        const corners = points.map(([x, y, z]) => project(x, y, z));
        const rows = corners.map(([, row]) => row);
        context.fillStyle = color;

        for (let row = Math.ceil(Math.min(...rows)); row < Math.max(...rows); row++) {
            const crossings = [];

            corners.forEach(([x1, y1], index) => {
                const [x2, y2] = corners[(index + 1) % corners.length];

                if ((row >= y1 && row < y2) || (row >= y2 && row < y1)) {
                    crossings.push(Math.round(x1 + ((row - y1) / (y2 - y1)) * (x2 - x1)));
                }
            });

            crossings.sort((a, b) => a - b);

            for (let index = 0; index + 1 < crossings.length; index += 2) {
                context.fillRect(crossings[index], row, crossings[index + 1] - crossings[index], 1);
            }
        }
    };

    const box = (x0, x1, y0, y1, z0, z1, [left, right, top]) => {
        if (top) {
            polygon([[x0, y0, z1], [x1, y0, z1], [x1, y1, z1], [x0, y1, z1]], top);
        }

        polygon([[x0, y1, z0], [x1, y1, z0], [x1, y1, z1], [x0, y1, z1]], left);
        polygon([[x1, y0, z0], [x1, y1, z0], [x1, y1, z1], [x1, y0, z1]], right);
    };

    const glow = ([x, y], radius, color, alpha) => {
        const gradient = context.createRadialGradient(x, y, 0, x, y, radius);
        gradient.addColorStop(0, color);
        gradient.addColorStop(1, `${color}00`);
        context.globalAlpha = alpha;
        context.fillStyle = gradient;
        context.fillRect(x - radius, y - radius, radius * 2, radius * 2);
        context.globalAlpha = 1;
    };

    const renderMeters = () => {
        meters.forEach((meter) => {
            const atQuota = meter.load >= meter.limit * 0.9;
            const state = meter.element.querySelector('[data-state]');
            state.textContent = atQuota ? 'au quota' : meter.load > meter.limit * 0.2 ? 'en charge' : 'au repos';
            state.classList.toggle('text-violet', atQuota);
            state.classList.toggle('text-faint', !atQuota);
            meter.element.querySelector('[data-pct]').textContent = Math.round(meter.load);

            const spark = meter.element.querySelector('[data-spark]');
            const sparkContext = spark.getContext('2d');
            sparkContext.clearRect(0, 0, spark.width, spark.height);
            sparkContext.fillStyle = getComputedStyle(state).color;

            meter.history.forEach((value, column) => {
                const height = Math.round((value / meter.limit) * (spark.height - 2));

                for (let row = 0; row <= height; row += 2) {
                    sparkContext.fillRect(column * 2, spark.height - 1 - row, 1, 1);
                }
            });
        });
    };

    const drawPane = (house, pane, palette, night) => {
        const point = (u, z) => (pane.side ? [house.x + house.width, u, z] : [u, house.y + house.depth, z]);
        const quad = (u0, u1, z0, z1) => [point(u0, z0), point(u1, z0), point(u1, z1), point(u0, z1)];
        const partying = house.level > 0.5;
        let glass = night && pane.lit ? palette.windowLit : palette.window;

        if (partying) {
            glass = palette.disco[(Math.floor(seconds * 2) + pane.offset) % palette.disco.length];
        }

        polygon(quad(pane.a - 0.4, pane.a + 3.9, pane.z - 0.4, pane.z + 5.4), palette.frame);
        polygon(quad(pane.a, pane.a + 3.5, pane.z, pane.z + 5), glass);

        if (partying) {
            pane.specks.forEach((speck, index) => {
                const [x, y] = project(...point(pane.a + ((seconds * 2.5 + speck.phase) % 3.5), pane.z + speck.height));
                rect(x, y, 1, 1, DISCO_COLORS[(index + pane.offset + Math.floor(seconds * 4)) % DISCO_COLORS.length]);
            });
        }

        if (partying || (night && pane.resident)) {
            const [x, y] = project(...point(pane.a + 1.75, pane.z));
            const bob = partying ? Math.round(Math.abs(Math.sin(seconds * 9 + pane.offset))) : 0;
            rect(x - 2, y - 3, 4, 3, palette.silhouette);
            rect(x - 1, y - 5 - bob, 2, 2, palette.silhouette);
        }
    };

    const drawHouse = (house, palette, night) => {
        const { x, y, width, depth, height, doorX } = house;
        const x1 = x + width;
        const y1 = y + depth;
        const middle = y + depth / 2;
        const ridge = height + house.roofHeight;
        const [left, right] = house.walls[night ? 'night' : 'day'];
        const [roof, roofDark] = house.roof[night ? 'night' : 'day'];
        const [chimneyX, chimneyY] = house.chimney;
        const slope = (from, to) => {
            const at = (fraction) => [y1 + 1 + fraction * (middle - y1 - 1), height - 1 + fraction * (ridge - height + 1)];
            const [yFrom, zFrom] = at(from);
            const [yTo, zTo] = at(to);
            return [[x - 1, yFrom, zFrom], [x1 + 1, yFrom, zFrom], [x1 + 1, yTo, zTo], [x - 1, yTo, zTo]];
        };

        if (house.level > 0.01) {
            glow(project(x + width / 2, middle, height / 2), 70, DISCO_COLORS[Math.floor(seconds * 1.5) % DISCO_COLORS.length], house.level * (night ? 0.25 : 0.12));
        }

        polygon([[doorX, y1, 0], [doorX + 3, y1, 0], [doorX + 3, 18, 0], [doorX, 18, 0]], palette.path);
        polygon([[x - 1, y - 1, height - 1], [x1 + 1, y - 1, height - 1], [x1 + 1, middle, ridge], [x - 1, middle, ridge]], roofDark);
        box(chimneyX, chimneyX + 2, chimneyY, chimneyY + 2, height, ridge + 2, [left, right, roofDark]);
        box(chimneyX - 0.3, chimneyX + 2.3, chimneyY - 0.3, chimneyY + 2.3, ridge + 2, ridge + 2.8, [roofDark, roofDark, roof]);
        box(x, x1, y, y1, 0, height, [left, right]);
        polygon([[x1, y, height], [x1, y1, height], [x1, middle, ridge]], right);
        polygon(slope(0, 1), roof);
        [0.3, 0.55, 0.8].forEach((fraction) => polygon(slope(fraction, fraction + 0.05), roofDark));

        house.panes.forEach((pane) => drawPane(house, pane, palette, night));

        polygon([[doorX - 0.4, y1, 0], [doorX + 3.4, y1, 0], [doorX + 3.4, y1, 7.4], [doorX - 0.4, y1, 7.4]], palette.frame);
        polygon([[doorX, y1, 0], [doorX + 3, y1, 0], [doorX + 3, y1, 7], [doorX, y1, 7]], palette.door);
        const [knobX, knobY] = project(doorX + 2.4, y1, 3.5);
        rect(knobX, knobY, 1, 1, palette.knob);
        box(doorX - 0.5, doorX + 3.5, y1, y1 + 0.8, 0, 0.6, palette.step);

        if (night) {
            const [lightX, lightY] = project(doorX + 3.9, y1, 8);
            glow([lightX, lightY], 8, '#f5c46b', 0.5);
            rect(lightX, lightY, 1, 1, '#f5c46b');
        }

        house.bushes.forEach((bushX) => box(bushX, bushX + 2, y1 + 0.2, y1 + 1.4, 0, 1.8, palette.bush));
    };

    const draw = () => {
        const night = document.documentElement.dataset.theme !== 'light';
        const palette = PALETTES[night ? 'night' : 'day'];

        const sky = context.createLinearGradient(0, 0, 0, HEIGHT);
        sky.addColorStop(0, palette.skyTop);
        sky.addColorStop(1, palette.skyBottom);
        context.fillStyle = sky;
        context.fillRect(0, 0, WIDTH, HEIGHT);

        if (night) {
            stars.forEach((star) => {
                context.globalAlpha = 0.3 + 0.7 * Math.abs(Math.sin(seconds * 1.5 + star.phase));
                rect(star.x, star.y, 1, 1, '#ffffff');
            });
            context.globalAlpha = 1;
            glow([WIDTH - 26, 18], 22, '#f3efd8', 0.18);
            rect(WIDTH - 32, 12, 12, 12, '#f3efd8');
            rect(WIDTH - 33, 14, 14, 8, '#f3efd8');
            rect(WIDTH - 29, 15, 3, 2, '#d8d1b0');
            rect(WIDTH - 24, 20, 2, 2, '#d8d1b0');
        } else {
            glow([WIDTH - 26, 18], 30, '#ffd43b', 0.4);
            rect(WIDTH - 32, 12, 12, 12, '#ffd43b');
            rect(WIDTH - 33, 14, 14, 8, '#ffd43b');
        }

        streaks.forEach((streak) => {
            for (let offset = 0; offset < streak.length; offset += 2) {
                context.globalAlpha = streak.alpha * (offset / streak.length);
                rect(streak.x - streak.length + offset, streak.y, 1, 1, palette.streaks[streak.shade % palette.streaks.length]);
            }
        });
        context.globalAlpha = 1;

        box(0, 60, 0, 25, -5, 0, [palette.groundLeft, palette.groundRight, palette.ground]);
        polygon([[0, 18, 0], [60, 18, 0], [60, 20.5, 0], [0, 20.5, 0]], palette.sidewalk);
        polygon([[0, 20.5, 0], [60, 20.5, 0], [60, 25, 0], [0, 25, 0]], palette.road);

        for (let x = 1; x < 58; x += 5) {
            polygon([[x, 22.4, 0], [x + 2.5, 22.4, 0], [x + 2.5, 23.2, 0], [x, 23.2, 0]], palette.roadLine);
        }

        houses.forEach((house) => drawHouse(house, palette, night));

        [20.25, 40.75].forEach((lampX) => {
            const [x, bottom] = project(lampX, 19.3);
            const [, top] = project(lampX, 19.3, 13);

            if (night) {
                glow([x, top], 22, '#f5c46b', 0.25);
            }

            rect(x, top, 1, bottom - top, palette.pole);
            rect(x - 1, top - 1, 3, 2, palette.lamp);
        });
    };

    const moveParty = (index) => {
        party = index;
        lastMove = seconds;

        if (reducedMotion) {
            houses.forEach((house, position) => {
                house.level = position === party ? 1 : 0;
            });
            meters.forEach((meter, position) => {
                meter.load = position === party ? meter.limit * 0.97 : 6;
                meter.history.fill(meter.load);
            });
            renderMeters();
            draw();
        }
    };

    const update = (delta) => {
        seconds += delta;

        if (seconds - lastMove > 9) {
            moveParty((party + 1) % houses.length);
        }

        houses.forEach((house, index) => {
            house.level += ((index === party ? 1 : 0) - house.level) * Math.min(1, delta * 2.5);
        });

        streaks.forEach((streak) => {
            streak.x += streak.speed * delta;

            if (streak.x - streak.length > WIDTH) {
                streak.x = -Math.random() * 60;
                streak.y = Math.floor(Math.random() * HEIGHT);
            }
        });

        meters.forEach((meter, index) => {
            const idle = 3 + Math.random() * 6;
            const target = idle + houses[index].level * (meter.limit * (0.94 + Math.random() * 0.06) - idle);
            meter.load += (target - meter.load) * Math.min(1, delta * 2.5);
        });

        if (seconds - lastSample > 0.2) {
            lastSample = seconds;
            meters.forEach((meter) => {
                meter.history.push(meter.load);
                meter.history.shift();
            });
            renderMeters();
        }
    };

    const frame = (now) => {
        update(Math.max(0, Math.min(0.1, (now - previousFrame) / 1000)));
        previousFrame = now;
        draw();

        if (visible) {
            requestAnimationFrame(frame);
        } else {
            running = false;
        }
    };

    new IntersectionObserver(([entry]) => {
        visible = entry.isIntersecting;

        if (visible && !running && !reducedMotion) {
            running = true;
            previousFrame = performance.now();
            requestAnimationFrame(frame);
        }
    }).observe(street);

    canvas.addEventListener('click', (event) => {
        const x = (event.offsetX / canvas.clientWidth) * WIDTH;
        const y = (event.offsetY / canvas.clientHeight) * HEIGHT;
        const distances = houses.map((house) => {
            const [centerX, centerY] = project(house.x + house.width / 2, house.y + house.depth / 2, house.height / 2);
            return Math.hypot(centerX - x, centerY - y);
        });
        const nearest = distances.indexOf(Math.min(...distances));

        if (distances[nearest] < 50) {
            moveParty(nearest);
        }
    });

    street.querySelectorAll('[data-house]').forEach((button) => {
        button.addEventListener('click', () => moveParty(Number(button.dataset.house)));
    });

    houses[party].level = 1;
    moveParty(party);
    renderMeters();
    draw();
}
