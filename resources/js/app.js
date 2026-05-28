import './bootstrap';
import { initFeedbackRating } from './feedback-rating';
import { initNavSearch, initYomuSearchPage } from './yomu-search';
import { initPasswordToggle } from './password-toggle';
import { initReadingHistory } from './reading-history';
import { initNavigationLoading } from './navigation-loading';

initNavigationLoading();

document.addEventListener('DOMContentLoaded', () => {
    initYomuSearchPage();
    initNavSearch();
    initFeedbackRating();
    initPasswordToggle();
    initReadingHistory();
});
