// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * LMS Labs Help Assistant page: ask a question and show the answer as steps.
 *
 * @module     local_lmslabshelp/main
 * @copyright  2026 LMS Labs
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Ajax from 'core/ajax';
import Templates from 'core/templates';
import {getString} from 'core/str';

/** Site pages that a word in an answer links to (only pages that need no course id). */
const LINK_MAP = {
    'course management': '/course/management.php',
    'site administration': '/admin/search.php',
    'enrolment methods': '/admin/settings.php?section=manageenrols',
    'site admin': '/admin/search.php',
    'cohorts': '/cohort/index.php',
    'cohort': '/cohort/index.php',
    'users': '/admin/user.php',
    'accounts': '/admin/user.php',
    'courses': '/course/management.php',
    'plugins': '/admin/plugins.php',
    'roles': '/admin/roles/manage.php',
    'categories': '/course/management.php',
    'dashboard': '/my/',
    'calendar': '/calendar/view.php',
};

const TIP_PREFIX = /^(TIP|NOTE|IMPORTANT|HINT|PRO TIP|WARNING)[:\s]/i;

const SKIP_PATTERNS = [
    /^step[-\s]*by[-\s]*step\s*instructions?[:\s]*$/i,
    /^instructions?[:\s]*$/i,
    /^detailed\s*steps?[:\s]*$/i,
    /^how\s*to[:\s]*$/i,
    /^procedure[:\s]*$/i,
    /^steps?[:\s]*$/i,
    /^navigate\s*to\s*\w+[:\s]*$/i,
    /^go\s*to\s*\w+[:\s]*$/i,
    /^open\s*\w+[:\s]*$/i,
    /^access\s*\w+[:\s]*$/i,
];

const DENIED_PHRASES = [
    'do not have permission', "don't have permission", 'you do not have', 'as a student',
    'contact your administrator', 'contact an administrator', 'requires administrator',
    'admin-only', 'only administrators',
];

/**
 * Escape text for HTML.
 *
 * @param {String} text
 * @returns {String}
 */
const escapeHtml = (text) => {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
};

/**
 * Cut text at a word boundary.
 *
 * @param {String} text
 * @param {Number} maxLen
 * @returns {String}
 */
const truncateAtWord = (text, maxLen) => {
    if (!text || text.length <= maxLen) {
        return text;
    }
    const truncated = text.substring(0, maxLen);
    const lastSpace = truncated.lastIndexOf(' ');
    if (lastSpace > maxLen * 0.7) {
        return truncated.substring(0, lastSpace) + '...';
    }
    return truncated + '...';
};

/**
 * Answer parser and renderer for one page.
 */
class HelpPage {
    /**
     * Set up the page.
     *
     * @param {HTMLElement} root The page container.
     */
    constructor(root) {
        this.root = root;
        let config = {};
        try {
            config = JSON.parse(root.dataset.config || '{}');
        } catch (e) {
            config = {};
        }
        this.siteBase = config.siteBase || '';
        this.adminPaths = config.adminPaths || {};
        this.docsBaseUrl = config.docsBaseUrl || 'https://docs.moodle.org/405/en/';
        this.moodleVersion = config.moodleVersion || '';
        this.showCredits = !!config.showCredits;
        this.recognition = null;
        this.listening = false;

        this.input = root.querySelector('[data-region="question"]');
        this.language = root.querySelector('[data-region="language"]');
        this.askButton = root.querySelector('[data-action="ask"]');
        this.micButton = root.querySelector('[data-action="voice"]');
        this.responseRegion = root.querySelector('[data-region="response"]');
        this.answerRegion = root.querySelector('[data-region="answer"]');
        this.errorRegion = root.querySelector('[data-region="error"]');
        this.errorText = root.querySelector('[data-region="errortext"]');

        this.askButton?.addEventListener('click', () => this.ask());
        this.input?.addEventListener('keydown', (e) => {
            if (e.key === 'Enter') {
                e.preventDefault();
                this.ask();
            }
        });
        this.setupVoice();
    }

    /**
     * Add links to site pages for the first mention of known words.
     *
     * @param {String} text Plain text.
     * @returns {String} HTML.
     */
    injectAdminLinks(text) {
        if (!text) {
            return '';
        }
        let escaped = escapeHtml(text);
        const keywords = Object.keys(LINK_MAP).sort((a, b) => b.length - a.length);
        const done = {};
        keywords.forEach((keyword) => {
            const baseWord = keyword.replace(/s$/, '');
            if (done[baseWord]) {
                return;
            }
            const regex = new RegExp('\\b(' + keyword.replace(/[.*+?^${}()|[\]\\]/g, '\\$&') + ')\\b', 'i');
            const match = escaped.match(regex);
            if (match) {
                const url = escapeHtml(this.siteBase + LINK_MAP[keyword]);
                escaped = escaped.replace(regex,
                    '<a href="' + url + '" target="_blank" rel="noopener" class="lms-admin-link">' + match[1] + '</a>');
                done[baseWord] = true;
            }
        });
        return escaped;
    }

    /**
     * Find the site page for a step.
     *
     * @param {String} text
     * @returns {Object|null} path and label.
     */
    findAdminPath(text) {
        const lower = (text || '').toLowerCase();
        const key = Object.keys(this.adminPaths).find((k) => lower.indexOf(k) !== -1);
        return key ? this.adminPaths[key] : null;
    }

    /**
     * Split the AI answer into an overview, steps and tips.
     *
     * @param {String} answer The answer text.
     * @returns {Object}
     */
    parseAnswer(answer) {
        const result = {steps: [], tips: [], docsLink: null, overview: null};
        if (!answer) {
            return result;
        }

        const topicMatch = answer.match(/docs\.moodle\.org\/\d+\/[a-z]+\/([A-Za-z0-9_-]+)/i);
        if (topicMatch) {
            result.docsLink = {
                url: this.docsBaseUrl + topicMatch[1],
                version: this.moodleVersion,
                topic: decodeURIComponent(topicMatch[1]).replace(/_/g, ' ').trim(),
            };
        }

        let text = answer
            .replace(/<a\b[^>]*>([\s\S]*?)<\/a>/gi, '$1')
            .replace(/<a\b[^>]*>/gi, '')
            .replace(/<\/a>/gi, '')
            .replace(/\[[^\]]*\]\(https?:\/\/docs\.moodle\.org[^)]*\)/gi, '')
            .replace(/\[([^\]]*(?:Moodle|Docs|docs)[^\]]*)\]\([^)]+\)/gi, '')
            .replace(/For further details[^.]*docs\.moodle\.org[^\n]*/gi, '')
            .replace(/refer to[^.]*docs\.moodle\.org[^\n]*/gi, '')
            .replace(/official Moodle documentation[^.]*\./gi, '')
            .replace(/For more (?:detailed\s+)?(?:information|details)[,\s]+(?:visit|see)[^.]*docs\.moodle\.org[^\n]*/gi, '')
            .replace(/For more (?:detailed\s+)?(?:information|details)[,\s]+(?:visit|see) the\s*$/gim, '')
            .replace(/For more (?:information|details)[:\s]+https?:\/\/[^\s\n]*/gi, '')
            .replace(/[[(]https?:\/\/docs\.moodle\.org[^\s\])]*[\])]?/gi, '')
            .replace(/https?:\/\/docs\.moodle\.org[^\s\n\])]*/gi, '');

        text = text.replace(/<ol[^>]*>([\s\S]*?)<\/ol>/gi, (match, content) => {
            let n = 0;
            return content.replace(/<li[^>]*>/gi, () => {
                n++;
                return '\n' + n + '. ';
            });
        });

        text = text
            .replace(/<\/?strong>/gi, '')
            .replace(/<\/?em>/gi, '')
            .replace(/<\/?p>/gi, '\n')
            .replace(/<br\s*\/?>/gi, '\n')
            .replace(/<\/?[ou]l>/gi, '\n')
            .replace(/<li>/gi, '\n- ')
            .replace(/<\/li>/gi, '')
            .replace(/<[^>]+>/g, '')
            .replace(/\*{1,2}([^*]+)\*{1,2}/g, '$1')
            .replace(/#{1,4}\s*/g, '')
            .replace(/[.!?]\s*-?\s*(?=Step\s*\d)/gi, '.\n')
            .replace(/[.!?]\s*-?\s*(?=\d+[.:)])/g, '.\n')
            .replace(/\s+-\s+(?=Step\s*\d)/gi, '\n')
            .replace(/\s+-\s+(?=\d+[.:)])/g, '\n');

        (text.match(/^TIP[:\s]+.+$/gim) || []).forEach((line) => {
            const tip = line.replace(/^TIP[:\s]+/i, '').trim();
            if (tip.length > 5) {
                result.tips.push(tip);
            }
        });
        text = text.replace(/^TIP[:\s]+.+$/gim, '');

        let current = null;
        let introSkipped = false;
        const addDetail = (detail) => {
            current.details.push(detail);
            if (!current.action) {
                current.action = this.findAdminPath(detail);
            }
        };

        text.split('\n').forEach((raw) => {
            const line = raw.trim();
            if (!line) {
                return;
            }
            if (!introSkipped && /^(certainly|sure|here's|here is|of course|i'd be happy|let me)/i.test(line)) {
                introSkipped = true;
                return;
            }
            const match = line.match(/^(?:step\s*)?(\d+)[.:)\-\s]+(.+)/i);
            if (match) {
                introSkipped = true;
                if (current) {
                    result.steps.push(current);
                }
                let title = match[2].trim().replace(/^[-\u2013\u2014\u2015\u2010\u2011\u2012\u2212\u2043]+\s*/g, '').trim();
                if (TIP_PREFIX.test(title)) {
                    const tip = title.replace(/^(TIP|NOTE|IMPORTANT|HINT|PRO TIP|WARNING)[:\s]+/i, '').trim();
                    if (tip) {
                        result.tips.push(tip);
                    }
                    current = null;
                    return;
                }
                title = title.replace(/^OVERVIEW[:\s]+/i, '').trim();
                current = {number: parseInt(match[1], 10), title: title, details: [], action: this.findAdminPath(title)};
            } else if (current) {
                const detail = line.replace(/^[-\u2013\u2014\u2022]+\s*/, '').trim();
                if (/^Go to https?:\/\/[a-z]+\.?$/i.test(detail) || /^[a-z]{2,4} and (select|choose|click)/i.test(detail) ||
                        /^For more information[.,]?\s*$/i.test(detail) || detail.length <= 5) {
                    return;
                }
                const sentences = detail.match(/[^.]+\./g);
                if (sentences && sentences.length > 1) {
                    sentences.map((s) => s.trim()).filter((s) => s.length > 10).forEach(addDetail);
                } else {
                    addDetail(detail);
                }
            } else if (/step\s*\d/i.test(line)) {
                line.split(/(?=step\s*\d)/gi).forEach((part) => {
                    const stepMatch = part.trim().match(/^step\s*(\d+)[.:)\-\s]*(.+)/i);
                    if (stepMatch) {
                        if (current) {
                            result.steps.push(current);
                        }
                        current = {
                            number: parseInt(stepMatch[1], 10),
                            title: truncateAtWord(stepMatch[2].trim(), 200),
                            details: [],
                            action: this.findAdminPath(stepMatch[2]),
                        };
                    }
                });
            } else if (line.length > 15) {
                result.tips.push(line);
            }
        });
        if (current) {
            result.steps.push(current);
        }

        this.extractOverview(text, result);

        const seenTargets = {};
        result.steps = result.steps.filter((step) => {
            const title = (step.title || '').trim();
            if (SKIP_PATTERNS.some((p) => p.test(title))) {
                return false;
            }
            const nav = title.toLowerCase().match(/(?:navigate|go|open|access)\s*(?:to\s*)?(.+)/i);
            if (nav) {
                const target = nav[1].replace(/[:\s]+$/, '');
                if (seenTargets[target]) {
                    return false;
                }
                seenTargets[target] = true;
            }
            return true;
        });

        if (result.steps.length === 0 && result.tips.length > 0) {
            result.steps = result.tips.slice(0, 5).map((tip) => ({
                number: 0, title: truncateAtWord(tip, 200), details: [], action: this.findAdminPath(tip),
            }));
            result.tips = [];
        }
        if (result.steps.length === 0) {
            const clean = text.replace(/\n+/g, ' ').trim();
            if (clean) {
                result.steps.push({number: 0, title: '', details: [clean], action: this.findAdminPath(clean)});
            }
        }
        result.steps.forEach((step, i) => {
            step.number = i + 1;
        });
        return result;
    }

    /**
     * Move the overview out of the steps.
     *
     * @param {String} text Cleaned answer text.
     * @param {Object} result Parsed answer, changed in place.
     */
    extractOverview(text, result) {
        const overviewMatch = text.match(/OVERVIEW[:\s]+([^\n]+)/i);
        if (overviewMatch) {
            let overview = overviewMatch[1].trim();
            const numbered = overview.search(/\s+\d+[.:)]/);
            if (numbered > 20) {
                overview = overview.substring(0, numbered).trim();
            }
            result.overview = overview;
            const overviewLower = overview.toLowerCase().substring(0, 40);
            result.tips = result.tips.filter((tip) => {
                const lower = tip.toLowerCase();
                return lower.indexOf(overviewLower) === -1 && lower.indexOf('overview') === -1;
            });
            if (result.steps.length > 0) {
                const first = (result.steps[0].title || '').toLowerCase().substring(0, 50);
                const start = overview.toLowerCase().substring(0, 50);
                if (start.indexOf(first) !== -1 || first.indexOf(start) !== -1) {
                    result.steps.shift();
                }
            }
            return;
        }
        if (result.steps.length > 0) {
            const first = result.steps[0];
            const lower = (first.title || '').toLowerCase();
            const isOverview = ['overview', 'to create', 'to add', 'to set up', 'to configure', 'follow these steps',
                'here is how', "here's how"].some((p) => lower.indexOf(p) !== -1) ||
                /^(to|for|in order to|when you want to)\s/i.test(lower);
            if (isOverview) {
                let overview = first.title.replace(/^(quick\s*)?overview[:\s]*/i, '').trim();
                if (first.details.length > 0) {
                    overview += ' ' + first.details.join(' ');
                }
                result.overview = overview;
                result.steps.shift();
            }
        }
    }

    /**
     * Template context for a parsed answer.
     *
     * @param {Object} parsed
     * @returns {Object}
     */
    buildContext(parsed) {
        let fullText = '';
        parsed.steps.forEach((step) => {
            fullText += ' ' + (step.title || '') + ' ' + step.details.join(' ');
        });
        fullText = fullText.toLowerCase();
        if (DENIED_PHRASES.some((p) => fullText.indexOf(p) !== -1)) {
            return {permissiondenied: true};
        }

        const firstAction = parsed.steps.map((s) => s.action).find((a) => a);
        const tips = parsed.tips.filter((tip) => tip.length >= 10 &&
            !/(visit|see) the\s*$/i.test(tip) &&
            !/^org\/\d+\//.test(tip) &&
            !/^https?:\/\//.test(tip) &&
            !/docs\.moodle\.org/i.test(tip));
        const action = firstAction ? {url: this.siteBase + firstAction.path, label: firstAction.label} : null;

        return {
            permissiondenied: false,
            overview: parsed.overview ? this.injectAdminLinks(parsed.overview) : '',
            steps: parsed.steps.map((step) => ({
                number: step.number,
                title: this.injectAdminLinks(step.title),
                details: step.details.map((d) => this.injectAdminLinks(d)),
            })),
            action: action,
            docslink: parsed.docsLink,
            hasbuttons: !!(action || parsed.docsLink),
            tips: tips.map((t) => this.injectAdminLinks(t)),
        };
    }

    /**
     * Show or hide the busy state.
     *
     * @param {Boolean} busy
     */
    setBusy(busy) {
        this.askButton.disabled = busy;
        this.input.disabled = busy;
        this.askButton.querySelector('.lms-btn-text').hidden = busy;
        this.askButton.querySelector('.lms-btn-loading').hidden = !busy;
    }

    /**
     * Show an error.
     *
     * @param {String} message
     */
    showError(message) {
        this.errorText.textContent = message;
        this.errorRegion.hidden = false;
    }

    /**
     * Ask the AI the typed question.
     */
    async ask() {
        const question = this.input.value.trim();
        this.responseRegion.hidden = true;
        this.errorRegion.hidden = true;
        if (!question) {
            this.showError(await getString('question_required', 'local_lmslabshelp'));
            return;
        }

        this.setBusy(true);
        try {
            const data = await Ajax.call([{
                methodname: 'local_lmslabshelp_ai_search',
                args: {query: question, language: this.language ? this.language.value : 'en'},
            }])[0];
            if (!data.success) {
                this.showError(data.message || await getString('search_failed', 'local_lmslabshelp'));
                return;
            }
            const context = this.buildContext(this.parseAnswer(data.answer));
            const {html, js} = await Templates.renderForPromise('local_lmslabshelp/answer', context);
            Templates.replaceNodeContents(this.answerRegion, html, js);
            this.responseRegion.hidden = false;
            if (this.showCredits && data.credits_remaining >= 0) {
                const credits = this.root.querySelector('[data-region="credits"]');
                if (credits) {
                    credits.textContent = Number(data.credits_remaining).toLocaleString();
                }
            }
        } catch (error) {
            this.showError(error.message || await getString('network_error', 'local_lmslabshelp'));
        } finally {
            this.setBusy(false);
        }
    }

    /**
     * Show the microphone state.
     *
     * @param {Boolean} listening
     */
    setListening(listening) {
        this.listening = listening;
        this.micButton.querySelector('.lms-mic-icon').hidden = listening;
        this.micButton.querySelector('.lms-mic-listening').hidden = !listening;
        this.micButton.classList.toggle('is-listening', listening);
    }

    /**
     * Speech input, where the browser supports it.
     */
    setupVoice() {
        if (!this.micButton) {
            return;
        }
        const Recognition = window.SpeechRecognition || window.webkitSpeechRecognition;
        if (!Recognition) {
            this.micButton.hidden = true;
            return;
        }
        this.recognition = new Recognition();
        this.recognition.continuous = false;
        this.recognition.interimResults = true;
        this.recognition.lang = document.documentElement.lang || 'en';
        this.recognition.onstart = () => this.setListening(true);
        this.recognition.onend = () => this.setListening(false);
        this.recognition.onresult = (event) => {
            let transcript = '';
            for (let i = event.resultIndex; i < event.results.length; i++) {
                transcript += event.results[i][0].transcript;
            }
            this.input.value = transcript;
        };
        this.recognition.onerror = async(event) => {
            this.setListening(false);
            if (event.error === 'not-allowed') {
                this.showError(await getString('mic_denied', 'local_lmslabshelp'));
            }
        };
        this.micButton.addEventListener('click', () => {
            if (this.listening) {
                this.recognition.stop();
            } else {
                this.recognition.start();
            }
        });
    }
}

/**
 * Start the page.
 *
 * @param {String} selector The page container.
 */
export const init = (selector) => {
    const root = document.querySelector(selector);
    if (root) {
        new HelpPage(root);
    }
};
