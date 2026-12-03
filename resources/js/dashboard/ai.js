import { request } from './api';

/**
 * Whether the server has the writing assistant switched on. The buttons that
 * call it are hidden otherwise, rather than offered and then refused.
 */
export function aiDraftsEnabled() {
    return document.querySelector('meta[name="ai-drafts"]')?.content === 'on';
}

/**
 * Ask the writing assistant for a draft. Nothing is saved: the caller puts
 * the draft in its form, and the admin decides whether to keep it.
 *
 * @param {'article'|'faq_answer'|'seo'} kind
 * @param {string} brief   What to write: the topic, the question, the page.
 * @param {string} context What the form holds already, to build on.
 */
export async function requestDraft(kind, brief, context = '') {
    const payload = await request('POST', '/api/ai/drafts', {
        kind,
        brief,
        context: context || null,
    });

    return payload?.data ?? {};
}
