import './bootstrap';
import * as bootstrap from 'bootstrap';
import { initAccessibility } from './modules/accessibility';
import { initCharts } from './modules/charts';
import { initForms } from './modules/forms';
import { initLearning } from './modules/learning';
import { initConsultation } from './modules/consultation';
import { initUi } from './modules/ui';
import { initQuiz, initFlashcards } from './modules/quiz';
import { initAssistant } from './modules/assistant';

window.bootstrap = bootstrap;

document.addEventListener('DOMContentLoaded', () => {
    initAccessibility();
    initForms();
    initCharts();
    initLearning();
    initConsultation();
    initUi();
    initQuiz();
    initFlashcards();
    initAssistant();

    // Tooltip Bootstrap (opsional, tidak menyimpan informasi penting).
    document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach((el) => new bootstrap.Tooltip(el));
});
