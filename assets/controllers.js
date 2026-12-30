/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

import { startStimulusApp } from '@symfony/stimulus-bundle';
import ReaderController from './js/reader.js';

// Front-end controllers in their own module tag, kebab-case names for value bindings, one Stimulus app shared per page
globalThis.c975lStimulusApp ??= startStimulusApp();
const app = globalThis.c975lStimulusApp;
app.register('book-reader', ReaderController);
