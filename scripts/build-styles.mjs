import { copyFileSync, mkdirSync } from 'node:fs';

const destination = new URL('../public/build/', import.meta.url);
mkdirSync(destination, { recursive: true });

copyFileSync(
    new URL('../node_modules/bootstrap/dist/css/bootstrap.min.css', import.meta.url),
    new URL('bootstrap.min.css', destination),
);
copyFileSync(
    new URL('../node_modules/bootstrap/dist/css/bootstrap.min.css.map', import.meta.url),
    new URL('bootstrap.min.css.map', destination),
);
copyFileSync(
    new URL('../node_modules/bootstrap/dist/js/bootstrap.bundle.min.js', import.meta.url),
    new URL('bootstrap.bundle.min.js', destination),
);
