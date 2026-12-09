/**
 * Dashboard warehouse map.
 *
 * Draws the selected warehouse as an isometric model (3D), a floor plan (2D) or a table from the
 * JSON served by WarehouseMapController. Changing a filter refetches that JSON; the view, the
 * colour metric, rotation and legend highlighting only redraw what is already loaded.
 *
 * Layout is an approximation built from the data: locations on the left (L) and right (R) of one
 * aisle, in code order, each holding its lines with the first line nearest the aisle.
 */
(function () {
    'use strict';

    // The page config is printed after this file, so wait for the document before reading it.
    document.addEventListener('DOMContentLoaded', function () {
        const root = document.getElementById('warehouse-map');
        if (root && window.warehouseMapConfig) {
            start(root, window.warehouseMapConfig);
        }
    });

    function start(root, config) {
        const $ = window.jQuery;
        const SVG = 'http://www.w3.org/2000/svg';
        const FILTERS = ['warehouse_id', 'customer_id', 'product_id', 'category_id', 'q'];
        const STOCK_FILTERS = ['customer_id', 'product_id', 'q'];
        const LEVELS = ['b1', 'b2', 'b3', 'b4'];
        const VIEWS = ['3d', '2d', 'table'];
        const METRICS = ['occupancy', 'quantity'];
        const COS30 = Math.cos(Math.PI / 6);

        const byId = (id) => document.getElementById('wm-' + id);
        const dom = {
            status: byId('status'),
            reset: byId('reset'),
            form: byId('filters'),
            note: byId('note'),
            kpis: byId('kpis'),
            stage: byId('stage'),
            stageTitle: byId('stage-title'),
            stageSummary: byId('stage-summary'),
            legend: byId('legend'),
            rotate: byId('rotate'),
            nav: byId('nav'),
            detail: byId('detail'),
            detailTitle: byId('detail-title'),
            detailFacts: byId('detail-facts'),
            detailBody: byId('detail-body'),
            detailClose: byId('detail-close'),
            tooltip: byId('tooltip'),
            inputs: {
                warehouse_id: byId('warehouse'),
                customer_id: byId('customer'),
                product_id: byId('product'),
                category_id: byId('category'),
                q: byId('search'),
            },
        };

        const format = {
            whole: new Intl.NumberFormat('en-US', { maximumFractionDigits: 0 }),
            decimal: new Intl.NumberFormat('en-US', { maximumFractionDigits: 1 }),
            quantity: new Intl.NumberFormat('en-US', { maximumFractionDigits: 3 }),
            compact: new Intl.NumberFormat('en-US', { notation: 'compact', maximumFractionDigits: 1 }),
        };

        const query = new URLSearchParams(window.location.search);
        const state = {
            filters: Object.fromEntries(FILTERS.map((key) => [key, query.get(key) || ''])),
            view: VIEWS.includes(query.get('view')) ? query.get('view') : '3d',
            metric: METRICS.includes(query.get('metric')) ? query.get('metric') : 'occupancy',
            warehouse: Number(query.get('wh')) || null,
            line: null,
            rotation: 3, // entrance at the front, L lanes on the left, as on the hangar drawings
            isolate: null,
            data: null,
            cells: new Map(),
            breaks: [0, 0, 0],
            maxQuantity: 0,
        };
        let dataRequest = 0;
        let detailRequest = 0;
        let detailItems = [];

        // ---------------------------------------------------------------- helpers

        function build(namespace, tag, attributes, children) {
            const node = namespace ? document.createElementNS(namespace, tag) : document.createElement(tag);
            Object.entries(attributes || {}).forEach(([name, value]) => {
                if (value === null || value === undefined || value === false) {
                    return;
                }
                if (name === 'text') {
                    node.textContent = value;
                } else {
                    node.setAttribute(name, value === true ? '' : value);
                }
            });
            (children || []).forEach((child) => {
                if (child !== null && child !== undefined && child !== false) {
                    node.append(child);
                }
            });

            return node;
        }

        // Names from the database only ever reach the page as text nodes or attributes, never as markup.
        const h = (tag, attributes, children) => build(null, tag, attributes, children);
        const s = (tag, attributes, children) => build(SVG, tag, attributes, children);
        const icon = (name, extra) => h('i', { class: 'fa-solid fa-' + name + (extra ? ' ' + extra : ''), 'aria-hidden': 'true' });
        const clamp = (value, min, max) => Math.min(Math.max(value, min), max);

        function t(key, values) {
            let text = config.i18n[key] || key;
            Object.entries(values || {}).forEach(([name, value]) => {
                text = text.split(':' + name).join(value);
            });

            return text;
        }

        async function getJson(url, parameters) {
            const target = new URL(url, window.location.origin);
            Object.entries(parameters).forEach(([name, value]) => {
                if (value !== '' && value !== null && value !== undefined) {
                    target.searchParams.set(name, value);
                }
            });
            const response = await fetch(target, {
                credentials: 'same-origin',
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            });
            if (!response.ok) {
                throw new Error('Request failed with status ' + response.status);
            }

            return response.json();
        }

        function syncUrl() {
            const next = new URLSearchParams();
            FILTERS.forEach((key) => state.filters[key] && next.set(key, state.filters[key]));
            if (state.view !== '3d') {
                next.set('view', state.view);
            }
            if (state.metric !== 'occupancy') {
                next.set('metric', state.metric);
            }
            if (state.warehouse) {
                next.set('wh', state.warehouse);
            }
            const text = next.toString();
            window.history.replaceState(null, '', window.location.pathname + (text ? '?' + text : ''));
        }

        // ---------------------------------------------------------------- reading a line

        const isOver = (line) => line.volume > line.capacity + 0.0005;
        const share = (used, capacity) => (capacity > 0 ? used / capacity : used > 0 ? Infinity : 0);
        const fillRatio = (line) => share(line.volume, line.capacity);
        const linePath = (cell) => [cell.warehouse.code, cell.location.code, cell.line.code].join(' · ');

        function percent(ratio) {
            if (!Number.isFinite(ratio) || ratio > 9.99) {
                return '>999%';
            }
            const value = ratio * 100;
            if (value > 0 && value < 1) {
                return '<1%';
            }

            // A line that is over capacity must never round down to a harmless-looking 100%.
            return format.whole.format(ratio > 1 ? Math.max(Math.round(value), 101) : Math.min(Math.round(value), 100)) + '%';
        }

        function quantity(value) {
            return value >= 10000 ? format.whole.format(value) : format.quantity.format(value);
        }

        /** Which colour level a line falls in for the active metric. */
        function levelOf(line) {
            if (!line.in_scope) {
                return 'off';
            }
            if (!line.items) {
                return 'empty';
            }
            if (state.metric === 'quantity') {
                return LEVELS[state.breaks.findIndex((limit) => line.quantity <= limit)] || 'b4';
            }
            if (isOver(line)) {
                return 'over';
            }

            return LEVELS[Math.min(Math.ceil(fillRatio(line) * 4), 4) - 1] || 'b1';
        }

        /** Block height in the 3D view, 0..1 of a full line. */
        function heightOf(line) {
            const value = state.metric === 'quantity'
                ? Math.sqrt(line.quantity / (state.maxQuantity || 1))
                : Math.min(fillRatio(line), 1);

            return Math.max(value, 0.06);
        }

        const valueLabel = (line) => (state.metric === 'quantity' ? format.compact.format(line.quantity) : percent(fillRatio(line)));

        function describe(cell) {
            const line = cell.line;
            if (!line.in_scope) {
                return linePath(cell) + ': ' + t('tip_off');
            }
            if (!line.items) {
                return linePath(cell) + ': ' + t('tip_empty');
            }

            return linePath(cell) + ': ' + t('tip_occupancy') + ' ' + percent(fillRatio(line))
                + ', ' + t('tip_quantity') + ' ' + quantity(line.quantity)
                + (isOver(line) ? ', ' + t('legend_over') : '');
        }

        function indexData(data) {
            const quantities = [];
            state.cells = new Map();
            data.warehouses.forEach((warehouse) => warehouse.locations.forEach((location) => location.lines.forEach((line) => {
                state.cells.set(line.id, { line, location, warehouse });
                if (line.in_scope && line.items) {
                    quantities.push(line.quantity);
                }
            })));
            quantities.sort((a, b) => a - b);
            state.maxQuantity = quantities.length ? quantities[quantities.length - 1] : 0;
            // Quantities are heavily skewed, so the quantity colours split the lines into quartiles.
            state.breaks = [0.25, 0.5, 0.75].map((part) => (
                quantities.length ? quantities[Math.max(Math.ceil(part * quantities.length) - 1, 0)] : 0
            ));
        }

        const selectedWarehouse = () => (state.data ? state.data.warehouses.find((warehouse) => warehouse.id === state.warehouse) : null);

        /** Keeps the current warehouse unless a stock filter leaves it with nothing to show. */
        function chooseWarehouse() {
            const list = state.data.warehouses;
            const current = list.find((warehouse) => warehouse.id === state.warehouse);
            const filtered = STOCK_FILTERS.some((key) => state.filters[key]);
            if (current && (!filtered || current.items > 0)) {
                return;
            }
            const best = filtered
                ? list.reduce((top, warehouse) => (warehouse.quantity > (top ? top.quantity : 0) ? warehouse : top), null)
                : null;
            state.warehouse = (best || current || list[0] || { id: null }).id;
        }

        // ---------------------------------------------------------------- layout shared by plan, model and thumbnails

        function layoutOf(warehouse) {
            const sides = { L: [], R: [] };
            warehouse.locations.forEach((location) => sides[location.side].push(location));
            const depth = (locations) => locations.reduce((max, location) => Math.max(max, location.lines.length), 0);

            return { warehouse, sides, bays: Math.max(sides.L.length, sides.R.length), depthL: depth(sides.L), depthR: depth(sides.R) };
        }

        function eachCell(layout, callback) {
            ['L', 'R'].forEach((side) => layout.sides[side].forEach((location, bay) => {
                location.lines.forEach((line, row) => callback({ line, location, warehouse: layout.warehouse, side, bay, row }));
            }));
        }

        /** Floor rectangle of a cell for a grid of { bay, row, aisle } sizes: L rows above the aisle, R rows below. */
        function cellRect(layout, cell, grid) {
            return {
                x: cell.bay * grid.bay,
                y: cell.side === 'L'
                    ? (layout.depthL - 1 - cell.row) * grid.row
                    : layout.depthL * grid.row + grid.aisle + cell.row * grid.row,
                w: grid.bay,
                h: grid.row,
            };
        }

        const extent = (layout, grid) => ({
            w: layout.bays * grid.bay,
            h: (layout.depthL + layout.depthR) * grid.row + grid.aisle,
            aisleY: layout.depthL * grid.row,
        });

        /**
         * Turns a layout rectangle the way the hangar drawings are held: entrance at the bottom, the L lanes left of
         * the aisle, the R lanes right of it, the first lane nearest the entrance.
         */
        const upright = (size, rect) => ({ x: rect.y, y: size.w - rect.x - rect.w, w: rect.h, h: rect.w });

        function binGroup(cell, level) {
            const interactive = level !== 'off';

            return s('g', {
                class: 'wm-bin wm-' + level,
                'data-line': cell.line.id,
                'data-level': level,
                tabindex: interactive ? 0 : null,
                role: interactive ? 'button' : null,
                'aria-label': describe(cell),
            });
        }

        const badge = (x, y) => s('g', { class: 'wm-badge', transform: 'translate(' + x.toFixed(1) + ',' + y.toFixed(1) + ')' }, [
            s('circle', { r: 6.5 }),
            s('text', { text: '!' }),
        ]);

        // ---------------------------------------------------------------- 2D floor plan

        function drawPlan(warehouse, layout) {
            const grid = { bay: clamp(420 / layout.bays, 44, 96), row: 78, aisle: 64 };
            const pad = { left: 40, top: 26, right: 40, bottom: 36 };
            const size = extent(layout, grid);
            const width = pad.left + size.h + pad.right;
            const height = pad.top + size.w + pad.bottom;
            const place = (rect) => {
                const turned = upright(size, rect);

                return { x: pad.left + turned.x, y: pad.top + turned.y, w: turned.w, h: turned.h };
            };
            const aisleX = pad.left + size.aisleY + grid.aisle / 2;
            const plan = s('svg', { class: 'wm-plan', viewBox: '0 0 ' + width + ' ' + height, role: 'group', 'aria-label': warehouse.code });
            plan.style.maxWidth = Math.round(width * 1.15) + 'px';
            if (layout.depthL + layout.depthR < 4) {
                plan.style.minWidth = '0';
            }

            plan.append(
                s('rect', { class: 'wm-aisle', x: aisleX - grid.aisle / 2 + 5, y: pad.top, width: grid.aisle - 10, height: size.w, rx: 4 }),
                s('text', {
                    class: 'wm-aisle-label',
                    x: aisleX,
                    y: pad.top + size.w / 2,
                    transform: 'rotate(-90 ' + aisleX + ' ' + (pad.top + size.w / 2) + ')',
                    text: t('aisle'),
                }),
                s('rect', { class: 'wm-door', x: aisleX - grid.aisle / 2 + 5, y: pad.top + size.w + 5, width: grid.aisle - 10, height: 4, rx: 2 }),
                s('text', { class: 'wm-door-label', x: aisleX, y: pad.top + size.w + 22, text: t('entrance') }),
            );

            ['L', 'R'].forEach((side) => {
                const locations = layout.sides[side];
                const depth = side === 'L' ? layout.depthL : layout.depthR;
                // Location codes run down the outer wall of each side.
                locations.forEach((location, bay) => {
                    const rect = place(cellRect(layout, { side, bay, row: 0 }, grid));
                    plan.append(s('text', {
                        class: 'wm-axis',
                        x: side === 'L' ? pad.left - 20 : pad.left + size.h + 20,
                        y: rect.y + rect.h / 2,
                        text: location.code,
                    }));
                });
                // Line codes head the columns, when every location on the side names that column the same.
                for (let row = 0; row < depth; row += 1) {
                    const codes = new Set(locations.filter((location) => location.lines[row]).map((location) => location.lines[row].code));
                    const rect = place(cellRect(layout, { side, bay: 0, row }, grid));
                    plan.append(s('text', {
                        class: 'wm-axis',
                        x: rect.x + rect.w / 2,
                        y: pad.top - 12,
                        text: codes.size === 1 ? codes.values().next().value : String(row + 1),
                    }));
                }
            });

            eachCell(layout, (cell) => {
                const rect = place(cellRect(layout, cell, grid));
                const level = levelOf(cell.line);
                const x = rect.x + 1.5;
                const y = rect.y + 2.5;
                const group = binGroup(cell, level);
                group.append(s('rect', { class: 'wm-cell', x, y, width: rect.w - 3, height: rect.h - 5, rx: 4 }));
                if (level !== 'empty' && level !== 'off') {
                    group.append(s('text', { class: 'wm-value', x: x + (rect.w - 3) / 2, y: y + (rect.h - 5) / 2, text: valueLabel(cell.line) }));
                }
                if (level === 'over') {
                    group.append(badge(x + rect.w - 3 - 10, y + 10));
                }
                plan.append(group);
            });

            return plan;
        }

        // ---------------------------------------------------------------- 3D isometric model

        /** Quarter-turns of the floor about its centre; rectangles stay axis-aligned, so one painter handles every angle. */
        function rotator(turns, width, depth) {
            const point = [
                (x, y) => [x, y],
                (x, y) => [depth - y, x],
                (x, y) => [width - x, depth - y],
                (x, y) => [y, width - x],
            ][turns];

            return {
                point,
                rect(x0, y0, x1, y1) {
                    const a = point(x0, y0);
                    const b = point(x1, y1);

                    return { x0: Math.min(a[0], b[0]), y0: Math.min(a[1], b[1]), x1: Math.max(a[0], b[0]), y1: Math.max(a[1], b[1]) };
                },
            };
        }

        function drawIso(warehouse, layout) {
            const grid = { bay: 1, row: 0.82, aisle: 0.9 };
            const size = extent(layout, grid);
            const scale = 58;
            const full = 1.3; // height of a completely full line, in floor units
            const gap = 0.07;
            const slab = 0.1;
            const turn = rotator(state.rotation, size.w, size.h);
            const bounds = { left: Infinity, top: Infinity, right: -Infinity, bottom: -Infinity };

            const project = (x, y, z) => {
                const px = (x - y) * COS30 * scale;
                const py = (x + y) * 0.5 * scale - z * scale;
                bounds.left = Math.min(bounds.left, px);
                bounds.right = Math.max(bounds.right, px);
                bounds.top = Math.min(bounds.top, py);
                bounds.bottom = Math.max(bounds.bottom, py);

                return [px, py];
            };
            const points = (corners) => corners.map((corner) => project(corner[0], corner[1], corner[2]).map((value) => value.toFixed(1)).join(',')).join(' ');
            // The viewer looks from the +x/+y corner, so only the top and the two faces at x1 and y1 are ever visible.
            const top = (box, z) => [[box.x0, box.y0, z], [box.x1, box.y0, z], [box.x1, box.y1, z], [box.x0, box.y1, z]];
            const left = (box, z0, z1) => [[box.x0, box.y1, z0], [box.x1, box.y1, z0], [box.x1, box.y1, z1], [box.x0, box.y1, z1]];
            const right = (box, z0, z1) => [[box.x1, box.y0, z0], [box.x1, box.y1, z0], [box.x1, box.y1, z1], [box.x1, box.y0, z1]];

            const shapes = [];
            const floor = turn.rect(0, 0, size.w, size.h);
            shapes.push(
                s('polygon', { class: 'wm-slab-side', points: points(left(floor, -slab, 0)) }),
                s('polygon', { class: 'wm-slab-side', points: points(right(floor, -slab, 0)) }),
                s('polygon', { class: 'wm-shade wm-shade-r', points: points(right(floor, -slab, 0)) }),
                s('polygon', { class: 'wm-slab', points: points(top(floor, 0)) }),
                s('polygon', { class: 'wm-aisle', points: points(top(turn.rect(0, size.aisleY + gap, size.w, size.aisleY + grid.aisle - gap), 0)) }),
                s('polygon', { class: 'wm-door', points: points(top(turn.rect(0, size.aisleY + gap, 0.09, size.aisleY + grid.aisle - gap), 0)) }),
            );

            const boxes = [];
            eachCell(layout, (cell) => {
                const rect = cellRect(layout, cell, grid);
                boxes.push({ cell, box: turn.rect(rect.x + gap, rect.y + gap, rect.x + rect.w - gap, rect.y + rect.h - gap) });
            });
            // Painter's order: equal-sized cells on a grid, so the far corner's distance sorts them correctly.
            boxes.sort((a, b) => (a.box.x0 + a.box.y0) - (b.box.x0 + b.box.y0));

            boxes.forEach(({ cell, box }) => {
                const level = levelOf(cell.line);
                const group = binGroup(cell, level);
                if (level === 'empty' || level === 'off') {
                    group.append(s('polygon', { class: 'wm-tile', points: points(top(box, 0)) }));
                    shapes.push(group);

                    return;
                }

                const height = heightOf(cell.line) * full;
                const leftFace = points(left(box, 0, height));
                const rightFace = points(right(box, 0, height));
                group.append(
                    s('polygon', { class: 'wm-face', points: leftFace }),
                    s('polygon', { class: 'wm-shade wm-shade-l', points: leftFace }),
                    s('polygon', { class: 'wm-face', points: rightFace }),
                    s('polygon', { class: 'wm-shade wm-shade-r', points: rightFace }),
                    s('polygon', { class: 'wm-face', points: points(top(box, height)) }),
                );
                if (height < full - 0.02) {
                    const edge = (x, y) => 'M' + project(x, y, height).join(' ') + 'L' + project(x, y, full).join(' ');
                    group.append(s('path', {
                        class: 'wm-ghost',
                        d: 'M' + points(top(box, full)).split(' ').join('L') + 'Z'
                            + edge(box.x0, box.y1) + edge(box.x1, box.y1) + edge(box.x1, box.y0),
                    }));
                }
                if (level === 'over') {
                    const centre = project((box.x0 + box.x1) / 2, (box.y0 + box.y1) / 2, height);
                    group.append(badge(centre[0], centre[1]));
                }
                shapes.push(group);
            });

            // Location codes sit just outside the wall their side backs onto.
            ['L', 'R'].forEach((side) => layout.sides[side].forEach((location, bay) => {
                const spot = turn.point((bay + 0.5) * grid.bay, side === 'L' ? -0.45 : size.h + 0.45);
                const at = project(spot[0], spot[1], 0);
                shapes.push(s('text', { class: 'wm-axis', x: at[0].toFixed(1), y: at[1].toFixed(1), text: location.code }));
            }));

            // The entrance is at the first-lane end of the aisle.
            const door = turn.point(-0.6, size.aisleY + grid.aisle / 2);
            const doorAt = project(door[0], door[1], 0);
            bounds.left = Math.min(bounds.left, doorAt[0] - 30);
            bounds.right = Math.max(bounds.right, doorAt[0] + 30);
            shapes.push(s('text', { class: 'wm-door-label', x: doorAt[0].toFixed(1), y: doorAt[1].toFixed(1), text: t('entrance') }));

            const pad = 18;
            const width = bounds.right - bounds.left + pad * 2;
            const height = bounds.bottom - bounds.top + pad * 2;
            const model = s('svg', {
                class: 'wm-iso',
                viewBox: [bounds.left - pad, bounds.top - pad, width, height].map((value) => value.toFixed(1)).join(' '),
                role: 'group',
                'aria-label': warehouse.code,
            }, shapes);
            model.style.maxWidth = Math.round(width * 1.15) + 'px';
            if (layout.bays < 5) {
                model.style.minWidth = '0';
            }

            return model;
        }

        // ---------------------------------------------------------------- table view

        function drawTable(warehouse) {
            const head = ['col_location', 'col_line', 'col_storage', 'col_capacity', 'col_volume', 'col_occupancy', 'col_quantity', 'col_batches'];
            const numeric = [3, 4, 6, 7];
            const rows = [];
            warehouse.locations.forEach((location) => location.lines.forEach((line) => {
                const level = levelOf(line);
                const used = line.in_scope && line.items > 0;
                rows.push(h('tr', {
                    class: 'wm-row',
                    'data-line': line.id,
                    'data-level': level,
                    tabindex: line.in_scope ? 0 : null,
                }, [
                    h('td', { class: 'fw-semibold text-gray-900', text: location.code }),
                    h('td', { text: line.code + (line.name ? ' · ' + line.name : '') }),
                    h('td', { text: line.category || '—' }),
                    h('td', { class: 'wm-num', text: format.decimal.format(line.capacity) }),
                    h('td', { class: 'wm-num', text: used ? format.decimal.format(line.volume) : '—' }),
                    h('td', {}, [h('span', { class: 'wm-level' }, [
                        h('i', { class: 'wm-swatch wm-' + level, 'aria-hidden': 'true', text: isOver(line) && used ? '!' : '' }),
                        !line.in_scope ? t('legend_off') : used ? percent(fillRatio(line)) + (isOver(line) ? ' · ' + t('legend_over') : '') : t('legend_empty'),
                    ])]),
                    h('td', { class: 'wm-num', text: used ? quantity(line.quantity) : '—' }),
                    h('td', { class: 'wm-num', text: used ? format.whole.format(line.items) : '—' }),
                ]));
            }));

            return h('div', { class: 'wm-table' }, [
                h('table', { class: 'table table-row-dashed table-row-gray-300 align-middle fs-7 gy-2 mb-0' }, [
                    h('thead', {}, [h('tr', {}, head.map((key, index) => h('th', { scope: 'col', class: numeric.includes(index) ? 'wm-num' : null, text: t(key) })))]),
                    h('tbody', { class: 'text-gray-700' }, rows),
                ]),
            ]);
        }

        // ---------------------------------------------------------------- page pieces

        const meter = (ratio) => h('span', { class: 'wm-meter', 'aria-hidden': 'true' }, [
            h('span', { style: 'width:' + (clamp(ratio, 0, 1) * 100).toFixed(1) + '%' }),
        ]);

        function message(text, action) {
            return h('div', { class: 'wm-message' }, [h('span', { text }), action]);
        }

        function kpi(label, value, sub, extra, mark) {
            return h('div', { class: 'card wm-kpi' }, [h('div', { class: 'card-body p-5' }, [
                h('div', { class: 'wm-kpi-label', text: label }),
                h('div', { class: 'wm-kpi-value' }, [mark, value]),
                extra,
                h('div', { class: 'wm-kpi-sub', text: sub }),
            ])]);
        }

        function renderKpis(summary) {
            const used = share(summary.occupied, summary.capacity);
            dom.kpis.replaceChildren(
                kpi(t('kpi_occupancy'), percent(used), t('volume_of', {
                    used: format.decimal.format(summary.occupied),
                    total: format.whole.format(summary.capacity),
                }), meter(used)),
                kpi(t('kpi_lines'), format.whole.format(summary.lines_used), t('lines_of', { total: format.whole.format(summary.lines_total) })),
                kpi(t('kpi_quantity'), quantity(summary.quantity), t('batches', { count: format.whole.format(summary.items) })),
                kpi(t('kpi_products'), format.whole.format(summary.products), t('customers', { count: format.whole.format(summary.customers) })),
                kpi(
                    t('kpi_over'),
                    format.whole.format(summary.lines_over),
                    t(summary.lines_over ? 'over_hint' : 'over_none'),
                    null,
                    summary.lines_over ? icon('triangle-exclamation', 'wm-status-critical') : icon('circle-check', 'wm-status-good'),
                ),
            );
        }

        function renderNote() {
            const filtered = STOCK_FILTERS.some((key) => state.filters[key]);
            dom.note.hidden = !filtered;
            dom.note.replaceChildren();
            if (filtered) {
                dom.note.append(icon('filter', 'me-2'), t(state.data.summary.items ? 'filtered_note' : 'no_match'));
            }
        }

        function drawThumb(warehouse) {
            const layout = layoutOf(warehouse);
            const grid = { bay: 5, row: 8, aisle: 6 };
            const size = extent(layout, grid);
            const thumb = s('svg', { class: 'wm-thumb', viewBox: '0 0 ' + Math.max(size.h, 1) + ' ' + Math.max(size.w, 1), 'aria-hidden': 'true' });
            eachCell(layout, (cell) => {
                const rect = upright(size, cellRect(layout, cell, grid));
                thumb.append(s('rect', { class: 'wm-' + levelOf(cell.line), x: rect.x + 0.5, y: rect.y + 0.5, width: rect.w - 1, height: rect.h - 1, rx: 1 }));
            });

            return thumb;
        }

        function renderNav() {
            const warehouses = state.data.warehouses;
            if (!warehouses.length) {
                dom.nav.replaceChildren(message(t('no_warehouses')));

                return;
            }
            dom.nav.replaceChildren(...warehouses.map((warehouse) => h('button', {
                type: 'button',
                class: 'wm-nav-item' + (warehouse.items ? '' : ' is-quiet'),
                'data-warehouse': warehouse.id,
            }, [
                drawThumb(warehouse),
                h('span', { class: 'wm-nav-body' }, [
                    h('span', { class: 'wm-nav-head' }, [
                        h('span', { class: 'wm-nav-code', text: warehouse.code }),
                        h('span', { class: 'wm-nav-value', text: percent(share(warehouse.occupied, warehouse.capacity)) }),
                    ]),
                    meter(share(warehouse.occupied, warehouse.capacity)),
                    h('span', { class: 'wm-nav-meta' }, [
                        h('span', { text: t('nav_meta', {
                            quantity: format.compact.format(warehouse.quantity),
                            used: warehouse.lines_used,
                            total: warehouse.lines_total,
                        }) }),
                        warehouse.lines_over > 0 && h('span', { class: 'wm-flag' }, [
                            icon('triangle-exclamation'),
                            t('lines_over', { count: warehouse.lines_over }),
                        ]),
                        !warehouse.is_active && h('span', { text: t('inactive') }),
                    ]),
                ]),
            ])));
            markActiveWarehouse();
        }

        function markActiveWarehouse() {
            dom.nav.querySelectorAll('.wm-nav-item').forEach((item) => {
                const active = Number(item.dataset.warehouse) === state.warehouse;
                item.classList.toggle('is-active', active);
                item.setAttribute('aria-pressed', String(active));
            });
        }

        function renderLegend(warehouse) {
            const counts = {};
            warehouse.locations.forEach((location) => location.lines.forEach((line) => {
                const level = levelOf(line);
                counts[level] = (counts[level] || 0) + 1;
            }));

            const entries = [['empty', t('legend_empty')]];
            if (state.metric === 'quantity') {
                const limits = state.breaks.map((limit) => format.compact.format(limit));
                // Quartile limits can coincide when few lines hold stock; a level with no range is left out.
                LEVELS.forEach((level, index) => {
                    if (index === 3) {
                        entries.push([level, '> ' + limits[2]]);
                    } else if (index === 0 || state.breaks[index] > state.breaks[index - 1]) {
                        entries.push([level, '≤ ' + limits[index]]);
                    }
                });
            } else {
                ['≤ 25%', '26–50%', '51–75%', '76–100%'].forEach((label, index) => entries.push([LEVELS[index], label]));
                entries.push(['over', t('legend_over')]);
            }
            if (counts.off) {
                entries.push(['off', t('legend_off')]);
            }
            if (state.isolate && !entries.some((entry) => entry[0] === state.isolate)) {
                state.isolate = null;
            }

            dom.legend.replaceChildren(
                h('span', { class: 'wm-legend-title', text: t(state.metric === 'quantity' ? 'tip_quantity' : 'tip_occupancy') }),
                ...entries.map(([level, label]) => h('button', {
                    type: 'button',
                    class: 'wm-legend-item',
                    'data-level': level,
                    'aria-pressed': String(state.isolate === level),
                    title: t('legend_hint'),
                }, [
                    h('i', { class: 'wm-swatch wm-' + level, 'aria-hidden': 'true', text: level === 'over' ? '!' : '' }),
                    label,
                    h('span', { class: 'wm-legend-count', text: format.whole.format(counts[level] || 0) }),
                ])),
            );
        }

        /** Re-applies the legend highlight and the selected line to whatever the stage currently shows. */
        function markStage() {
            dom.stage.querySelectorAll('[data-line]').forEach((node) => {
                node.classList.toggle('is-dim', Boolean(state.isolate) && node.dataset.level !== state.isolate);
                node.classList.toggle('is-selected', Number(node.dataset.line) === state.line);
            });
            dom.legend.querySelectorAll('.wm-legend-item').forEach((item) => {
                item.setAttribute('aria-pressed', String(item.dataset.level === state.isolate));
            });
        }

        function renderStage() {
            const warehouse = selectedWarehouse();
            hideTooltip();
            dom.rotate.hidden = state.view !== '3d' || !warehouse;
            if (!warehouse) {
                dom.stageTitle.textContent = ' ';
                dom.stageSummary.textContent = ' ';
                dom.stage.replaceChildren(message(t('no_warehouses')));
                dom.legend.replaceChildren();

                return;
            }

            dom.stageTitle.textContent = warehouse.name && warehouse.name !== warehouse.code
                ? warehouse.code + ' · ' + warehouse.name
                : warehouse.code;
            dom.stageSummary.textContent = t('stage_summary', {
                percent: percent(share(warehouse.occupied, warehouse.capacity)),
                volume: t('volume_of', { used: format.decimal.format(warehouse.occupied), total: format.whole.format(warehouse.capacity) }),
                quantity: quantity(warehouse.quantity),
                used: warehouse.lines_used,
                total: warehouse.lines_total,
            });

            const layout = layoutOf(warehouse);
            if (!layout.bays) {
                dom.stage.replaceChildren(message(t('no_locations')));
                dom.legend.replaceChildren();

                return;
            }
            dom.stage.replaceChildren(
                state.view === '3d' ? drawIso(warehouse, layout) : state.view === '2d' ? drawPlan(warehouse, layout) : drawTable(warehouse),
            );
            renderLegend(warehouse);
            markStage();
        }

        function render() {
            renderNote();
            renderKpis(state.data.summary);
            renderNav();
            renderStage();
        }

        // ---------------------------------------------------------------- tooltip

        function tooltipContent(cell) {
            const line = cell.line;
            const row = (label, value) => h('div', { class: 'wm-tip-row' }, [h('span', { text: label }), h('span', { text: value })]);
            const nodes = [h('div', { class: 'wm-tip-title', text: linePath(cell) + (line.name ? ' · ' + line.name : '') })];
            const capacity = format.decimal.format(line.capacity) + ' ' + t('unit');

            if (!line.in_scope) {
                return nodes.concat(h('div', { text: t('tip_off') }));
            }
            if (!line.items) {
                return nodes.concat(
                    h('div', { class: 'wm-tip-state', text: t('tip_empty') }),
                    row(t('tip_capacity'), capacity),
                    line.category && row(t('tip_storage'), line.category),
                ).filter(Boolean);
            }

            // The value the map is coloured by leads; the rest follows as detail.
            nodes.push(h('div', { class: 'wm-tip-lead' }, state.metric === 'quantity'
                ? [h('strong', { text: quantity(line.quantity) }), t('tip_on_hand')]
                : [h('strong', { text: percent(fillRatio(line)) }), t('tip_of_capacity')]));
            if (isOver(line)) {
                nodes.push(h('div', { class: 'wm-tip-state' }, [icon('triangle-exclamation'), t('legend_over')]));
            }
            nodes.push(
                row(t('tip_volume'), t('volume_of', { used: format.decimal.format(line.volume), total: format.decimal.format(line.capacity) })),
                state.metric === 'quantity' ? row(t('tip_occupancy'), percent(fillRatio(line))) : row(t('tip_quantity'), quantity(line.quantity)),
                row(t('tip_batches'), format.whole.format(line.items)),
                row(t('tip_products'), format.whole.format(line.products)),
            );
            if (line.category) {
                nodes.push(row(t('tip_storage'), line.category));
            }
            nodes.push(h('div', { class: 'wm-tip-hint', text: t('tip_open') }));

            return nodes;
        }

        function showTooltip(target, clientX, clientY) {
            const cell = state.cells.get(Number(target.dataset.line));
            if (!cell || state.view === 'table') {
                return;
            }
            if (dom.tooltip.dataset.line !== target.dataset.line) {
                dom.tooltip.dataset.line = target.dataset.line;
                dom.tooltip.replaceChildren(...tooltipContent(cell));
            }
            dom.tooltip.hidden = false;

            const frame = root.getBoundingClientRect();
            const box = dom.tooltip.getBoundingClientRect();
            let left = clientX - frame.left + 14;
            let top = clientY - frame.top + 14;
            if (left + box.width > frame.width) {
                left = clientX - frame.left - box.width - 14;
            }
            if (clientY + 14 + box.height > window.innerHeight) {
                top = clientY - frame.top - box.height - 14;
            }
            dom.tooltip.style.left = Math.max(left, 0) + 'px';
            dom.tooltip.style.top = Math.max(top, 0) + 'px';
        }

        function hideTooltip() {
            dom.tooltip.hidden = true;
            delete dom.tooltip.dataset.line;
        }

        // ---------------------------------------------------------------- stock held in one line

        function closeDetail() {
            state.line = null;
            detailRequest += 1;
            dom.detail.hidden = true;
            markStage();
        }

        function renderDetailHead(cell) {
            const line = cell.line;
            const fact = (text, mark) => h('span', { class: 'badge badge-light fs-8 fw-semibold' }, [mark, text]);
            dom.detailTitle.textContent = t('detail_title', { line: linePath(cell) + (line.name ? ' · ' + line.name : '') });
            dom.detailFacts.replaceChildren(...[
                line.category && fact(t('tip_storage') + ': ' + line.category),
                fact(t('tip_capacity') + ': ' + format.decimal.format(line.capacity) + ' ' + t('unit')),
                line.items > 0 && fact(t('tip_volume') + ': ' + format.decimal.format(line.volume) + ' ' + t('unit') + ' (' + percent(fillRatio(line)) + ')'),
                line.items > 0 && fact(t('tip_quantity') + ': ' + quantity(line.quantity)),
                line.items > 0 && isOver(line) && fact(t('legend_over'), icon('triangle-exclamation', 'wm-status-critical me-1')),
            ].filter(Boolean));
        }

        function renderDetailRows(total, nextPage) {
            if (!detailItems.length) {
                dom.detailBody.replaceChildren(h('p', { class: 'text-gray-600 mb-0', text: t('detail_empty') }));

                return;
            }
            const head = ['col_product', 'col_customer', 'col_inbound', 'col_batch', 'col_position', 'col_on_hand', 'col_received', 'col_volume'];
            const two = (main, minor) => [h('div', { class: 'text-gray-900 fw-semibold', text: main || '—' }), minor && h('div', { class: 'text-gray-600 fs-8', text: minor })];
            const rows = detailItems.map((item) => h('tr', {}, [
                h('td', {}, two(item.product, item.barcode)),
                h('td', { text: item.customer || '—' }),
                h('td', {}, two(item.inbound, item.inbound_date)),
                h('td', { text: item.batch || '—' }),
                h('td', { text: [item.level, item.pallet].filter((part) => part !== null && part !== '').join(' / ') || '—' }),
                h('td', { class: 'wm-num text-gray-900 fw-semibold', text: quantity(item.on_hand) + (item.unit ? ' ' + item.unit : '') }),
                h('td', { class: 'wm-num', text: quantity(item.received) }),
                h('td', { class: 'wm-num', text: format.decimal.format(item.volume) }),
            ]));

            dom.detailBody.replaceChildren(
                h('div', { class: 'table-responsive' }, [
                    h('table', { class: 'table table-row-dashed table-row-gray-300 align-middle fs-7 gy-3 mb-0' }, [
                        h('thead', {}, [h('tr', { class: 'text-gray-600 fw-semibold text-nowrap' }, head.map((key, index) => h('th', {
                            scope: 'col',
                            class: index > 4 ? 'wm-num' : null,
                            text: t(key),
                        })))]),
                        h('tbody', { class: 'text-gray-700' }, rows),
                    ]),
                ]),
                h('div', { class: 'd-flex flex-wrap align-items-center justify-content-between gap-3 mt-4' }, [
                    h('span', { class: 'text-gray-600 fs-7', text: t('detail_count', { shown: format.whole.format(detailItems.length), total: format.whole.format(total) }) }),
                    nextPage && h('button', { type: 'button', class: 'btn btn-sm btn-light-primary', 'data-page': nextPage, text: t('load_more') }),
                ]),
            );
        }

        async function loadDetail(page) {
            const cell = state.cells.get(state.line);
            if (!cell) {
                closeDetail();

                return;
            }
            const request = ++detailRequest;
            if (page === 1) {
                detailItems = [];
                renderDetailHead(cell);
                dom.detailBody.replaceChildren(h('p', { class: 'text-gray-600 mb-0', text: t('loading') }));
                dom.detail.hidden = false;
            }
            try {
                const data = await getJson(config.urls.line.replace('__LINE__', cell.line.id), {
                    customer_id: state.filters.customer_id,
                    product_id: state.filters.product_id,
                    category_id: state.filters.category_id,
                    q: state.filters.q,
                    page,
                });
                if (request !== detailRequest) {
                    return;
                }
                detailItems = detailItems.concat(data.items);
                renderDetailRows(data.total, data.next_page);
            } catch (error) {
                if (request === detailRequest) {
                    dom.detailBody.replaceChildren(h('p', { class: 'text-gray-600 mb-0', text: t('detail_error') }));
                }
            }
        }

        function selectLine(id) {
            const cell = state.cells.get(id);
            if (!cell || !cell.line.in_scope) {
                return;
            }
            state.line = id;
            markStage();
            loadDetail(1).then(() => dom.detail.scrollIntoView({ behavior: 'smooth', block: 'nearest' }));
        }

        // ---------------------------------------------------------------- loading

        async function load() {
            const request = ++dataRequest;
            root.classList.add('is-loading');
            dom.status.textContent = t('loading');
            syncUrl();
            try {
                const data = await getJson(config.urls.data, state.filters);
                if (request !== dataRequest) {
                    return;
                }
                state.data = data;
                indexData(data);
                chooseWarehouse();
                showProduct(data.product);
                dom.status.textContent = '';
                render();
                syncUrl();
                if (state.line) {
                    // The open line may have dropped out of the map, or hold different stock now.
                    const cell = state.cells.get(state.line);
                    if (cell && cell.warehouse.id === state.warehouse) {
                        loadDetail(1);
                    } else {
                        closeDetail();
                    }
                }
            } catch (error) {
                if (request !== dataRequest) {
                    return;
                }
                dom.status.textContent = '';
                dom.legend.replaceChildren();
                dom.stage.replaceChildren(message(t('error'), h('button', { type: 'button', class: 'btn btn-sm btn-light-primary', 'data-retry': true, text: t('retry') })));
            } finally {
                if (request === dataRequest) {
                    root.classList.remove('is-loading');
                }
            }
        }

        // ---------------------------------------------------------------- filters

        /** Puts a value into a filter control without firing the change handlers that would reload the map. */
        function showFilter(key, value) {
            const input = dom.inputs[key];
            if (key === 'q') {
                input.value = value;
            } else {
                $(input).val(value || null).trigger('change.select2');
            }
        }

        /** The product picker loads its options on demand, so a preselected product has to be added by hand. */
        function showProduct(product) {
            const input = dom.inputs.product_id;
            if (product && !input.querySelector('option[value="' + product.id + '"]')) {
                input.append(new Option(product.text, product.id, true, true));
                $(input).trigger('change.select2');
            }
        }

        function setFilter(key, value) {
            value = (value || '').trim();
            if (state.filters[key] === value) {
                return;
            }
            state.filters[key] = value;
            if (key === 'customer_id' && state.filters.product_id) {
                // The product list depends on the customer, so a stale product would silently empty the map.
                state.filters.product_id = '';
                showFilter('product_id', '');
            }
            if (key === 'warehouse_id' && value) {
                state.warehouse = Number(value);
            }
            load();
        }

        function bindFilters() {
            $(dom.inputs.product_id).select2({
                dir: config.direction,
                width: '100%',
                allowClear: true,
                placeholder: config.placeholders.product,
                language: {
                    searching: () => t('searching'),
                    loadingMore: () => t('loading_more'),
                    noResults: () => t('no_results'),
                    errorLoading: () => t('search_error'),
                },
                ajax: {
                    url: config.urls.products,
                    dataType: 'json',
                    delay: 250,
                    data: (parameters) => ({
                        warehouse_id: state.filters.warehouse_id,
                        customer_id: state.filters.customer_id,
                        category_id: state.filters.category_id,
                        q: parameters.term || '',
                        page: parameters.page || 1,
                    }),
                },
            });

            ['warehouse_id', 'customer_id', 'product_id', 'category_id'].forEach((key) => {
                showFilter(key, state.filters[key]);
                $(dom.inputs[key]).on('change', function () {
                    setFilter(key, this.value);
                });
            });

            let typing = null;
            showFilter('q', state.filters.q);
            dom.inputs.q.addEventListener('input', () => {
                window.clearTimeout(typing);
                typing = window.setTimeout(() => setFilter('q', dom.inputs.q.value), 350);
            });
            dom.form.addEventListener('submit', (event) => {
                event.preventDefault();
                window.clearTimeout(typing);
                setFilter('q', dom.inputs.q.value);
            });

            dom.reset.addEventListener('click', () => {
                window.clearTimeout(typing);
                FILTERS.forEach((key) => {
                    state.filters[key] = '';
                    showFilter(key, '');
                });
                state.isolate = null;
                load();
            });
        }

        function bindToggles() {
            [['wm-view', 'view'], ['wm-metric', 'metric']].forEach(([name, key]) => {
                root.querySelectorAll('input[name="' + name + '"]').forEach((input) => {
                    input.checked = input.value === state[key];
                    input.addEventListener('change', () => {
                        state[key] = input.value;
                        syncUrl();
                        if (!state.data) {
                            return;
                        }
                        // The metric recolours the warehouse list too; the view only changes the stage.
                        if (key === 'metric') {
                            renderNav();
                        }
                        renderStage();
                    });
                });
            });

            dom.rotate.addEventListener('click', (event) => {
                const button = event.target.closest('[data-turn]');
                if (button && state.data) {
                    state.rotation = (state.rotation + Number(button.dataset.turn) + 4) % 4;
                    renderStage();
                }
            });
        }

        function bindStage() {
            const lineOf = (event) => event.target.closest('[data-line]');

            dom.stage.addEventListener('pointermove', (event) => {
                const target = lineOf(event);
                target ? showTooltip(target, event.clientX, event.clientY) : hideTooltip();
            });
            dom.stage.addEventListener('pointerleave', hideTooltip);
            dom.stage.addEventListener('focusin', (event) => {
                const target = lineOf(event);
                if (target) {
                    const box = target.getBoundingClientRect();
                    showTooltip(target, box.left + box.width / 2, box.top + box.height / 2);
                }
            });
            dom.stage.addEventListener('focusout', hideTooltip);
            dom.stage.addEventListener('click', (event) => {
                const target = lineOf(event);
                if (target) {
                    selectLine(Number(target.dataset.line));
                } else if (event.target.closest('[data-retry]')) {
                    load();
                }
            });
            dom.stage.addEventListener('keydown', (event) => {
                if ((event.key === 'Enter' || event.key === ' ') && event.target.matches('[data-line]')) {
                    event.preventDefault();
                    selectLine(Number(event.target.dataset.line));
                }
            });

            dom.legend.addEventListener('click', (event) => {
                const item = event.target.closest('[data-level]');
                if (item) {
                    state.isolate = state.isolate === item.dataset.level ? null : item.dataset.level;
                    markStage();
                }
            });

            dom.nav.addEventListener('click', (event) => {
                const item = event.target.closest('[data-warehouse]');
                if (!item || Number(item.dataset.warehouse) === state.warehouse) {
                    return;
                }
                state.warehouse = Number(item.dataset.warehouse);
                state.isolate = null;
                closeDetail();
                markActiveWarehouse();
                renderStage();
                syncUrl();
            });

            dom.detailClose.addEventListener('click', closeDetail);
            dom.detailBody.addEventListener('click', (event) => {
                const more = event.target.closest('[data-page]');
                if (more) {
                    more.disabled = true;
                    loadDetail(Number(more.dataset.page));
                }
            });
        }

        bindFilters();
        bindToggles();
        bindStage();
        load();
    }
})();
