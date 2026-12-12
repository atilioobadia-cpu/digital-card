/**
 * Public card page: render the card or explain that the name is not
 * registered.
 */

import { openModal, readJson, withBase } from './ui.js';
import { renderCard } from './card.js';
import './pwa.js';

const data = readJson('page-data');
const slot = document.getElementById('card-slot');

if (data.notFound) {
    if (slot) {
        const card = document.createElement('article');
        card.className = 'business-card is-visible';

        const body = document.createElement('div');
        body.className = 'card-body';

        const title = document.createElement('h1');
        title.className = 'page-title';
        title.textContent = 'Card not found';

        const text = document.createElement('p');
        text.className = 'page-sub';
        text.textContent = 'This digital business card is unavailable. The person may have left the company or the link may be wrong.';

        const link = document.createElement('a');
        link.className = 'btn btn-primary btn-block';
        link.href = withBase('/');
        link.textContent = 'Go to Staff Directory';

        body.append(title, text, link);
        card.append(body);
        slot.replaceChildren(card);
    }
    window.addEventListener('load', () => openModal('not-registered-modal'));
} else if (data.staff && slot) {
    renderCard(slot, data.staff, { heading: 'h1' });
}
