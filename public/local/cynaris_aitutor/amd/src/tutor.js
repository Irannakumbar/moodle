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
 * Interactive AJAX controller for the Cynaris AI Study Tutor.
 *
 * @module     local_cynaris_aitutor/tutor
 * @copyright  2026 Iranna Kumbar (Cynaris Solutions Internship)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
define(['core/ajax'], function(Ajax) {
    'use strict';

    /**
     * Append a sanitized message bubble to the chat thread using textContent only.
     *
     * @param {HTMLElement} thread Thread container element.
     * @param {boolean} isStudent True for student prompt, false for AI response.
     * @param {string} roleLabel Display role label.
     * @param {string} text Plain message body.
     * @param {string} providerLabel Optional provider indicator badge.
     */
    function appendMessage(thread, isStudent, roleLabel, text, providerLabel) {
        var emptyState = thread.querySelector('[data-region="empty-state"]');
        if (emptyState) {
            emptyState.remove();
        }

        var msg = document.createElement('div');
        msg.className = 'cynaris-aitutor-msg ' + (isStudent ? 'cynaris-aitutor-msg-student' : 'cynaris-aitutor-msg-tutor');

        var meta = document.createElement('div');
        meta.className = 'cynaris-aitutor-msg-meta';

        var role = document.createElement('span');
        role.className = 'cynaris-aitutor-role';
        role.textContent = roleLabel;
        meta.appendChild(role);

        if (providerLabel) {
            var badge = document.createElement('span');
            badge.className = 'cynaris-aitutor-provider-badge';
            badge.textContent = providerLabel;
            meta.appendChild(badge);
        }

        var body = document.createElement('div');
        body.className = 'cynaris-aitutor-msg-body';
        body.textContent = text;

        msg.appendChild(meta);
        msg.appendChild(body);
        thread.appendChild(msg);
        thread.scrollTop = thread.scrollHeight;
    }

    return {
        /**
         * Initialize the AI Tutor chat UI.
         *
         * @param {string} selector Root container CSS selector.
         * @param {number} maxLength Maximum allowed characters per prompt.
         * @param {Object} strings Localized UI strings.
         */
        init: function(selector, maxLength, strings) {
            var root = document.querySelector(selector);
            if (!root) {
                return;
            }

            var form = root.querySelector('[data-region="ask-form"]');
            var input = root.querySelector('[data-region="question-input"]');
            var courseSelect = root.querySelector('[data-region="course-select"]');
            var thread = root.querySelector('[data-region="thread"]');
            var loading = root.querySelector('[data-region="loading"]');
            var errorBox = root.querySelector('[data-region="error-box"]');
            var errorText = root.querySelector('[data-region="error-text"]');
            var retryBtn = root.querySelector('[data-region="retry-btn"]');
            var submitBtn = root.querySelector('[data-region="submit-btn"]');
            var clearBtn = root.querySelector('[data-region="clear-chat"]');
            var charCount = root.querySelector('[data-region="char-count"]');
            var chips = root.querySelectorAll('[data-region="starter-chip"]');

            var history = [];
            var inFlight = false;
            var lastQuestion = '';

            function setError(message, canRetry) {
                if (!errorBox) {
                    return;
                }
                if (message) {
                    if (errorText) {
                        errorText.textContent = message;
                    } else {
                        errorBox.textContent = message;
                    }
                    if (retryBtn) {
                        retryBtn.classList.toggle('d-none', !canRetry);
                    }
                    errorBox.classList.remove('d-none');
                } else {
                    if (errorText) {
                        errorText.textContent = '';
                    } else {
                        errorBox.textContent = '';
                    }
                    if (retryBtn) {
                        retryBtn.classList.add('d-none');
                    }
                    errorBox.classList.add('d-none');
                }
            }

            function setLoading(active) {
                inFlight = active;
                if (submitBtn) {
                    submitBtn.disabled = active;
                }
                if (loading) {
                    loading.classList.toggle('d-none', !active);
                }
            }

            function updateCounter() {
                if (charCount && input) {
                    charCount.textContent = input.value.length + ' / ' + maxLength;
                }
            }

            if (input) {
                input.addEventListener('input', updateCounter);
                updateCounter();
            }

            Array.prototype.forEach.call(chips, function(chip) {
                chip.addEventListener('click', function() {
                    if (input && !inFlight) {
                        input.value = chip.getAttribute('data-prompt') || '';
                        updateCounter();
                        input.focus();
                    }
                });
            });

            if (clearBtn && thread) {
                clearBtn.addEventListener('click', function() {
                    if (inFlight) {
                        return;
                    }
                    history = [];
                    setError('');
                    thread.innerHTML = '';
                    var emptyDiv = document.createElement('div');
                    emptyDiv.className = 'cynaris-aitutor-empty';
                    emptyDiv.setAttribute('data-region', 'empty-state');
                    emptyDiv.textContent = strings.emptyThread;
                    thread.appendChild(emptyDiv);
                });
            }

            function sendQuestion(question) {
                var courseId = courseSelect ? parseInt(courseSelect.value, 10) || 0 : 0;
                lastQuestion = question;
                setError('', false);
                setLoading(true);

                Ajax.call([{
                    methodname: 'local_cynaris_aitutor_ask_tutor',
                    args: {
                        question: question,
                        courseid: courseId,
                        history: JSON.stringify(history.slice(-6))
                    }
                }])[0].done(function(res) {
                    setLoading(false);
                    if (!res || !res.success) {
                        setError((res && res.error) ? res.error : strings.networkError, true);
                        return;
                    }

                    var providerLabel = res.provider === 'openrouter'
                        ? strings.providerOpenRouter
                        : strings.providerGroq;

                    appendMessage(thread, true, strings.roleStudent, question, '');
                    appendMessage(thread, false, strings.roleTutor, res.response, providerLabel);

                    history.push({role: 'user', content: question});
                    history.push({role: 'assistant', content: res.response});
                    lastQuestion = '';
                    input.value = '';
                    updateCounter();
                }).fail(function(err) {
                    setLoading(false);
                    var msg = (err && err.message) ? err.message : strings.networkError;
                    setError(msg, true);
                });
            }

            if (retryBtn) {
                retryBtn.addEventListener('click', function() {
                    if (!inFlight && lastQuestion) {
                        sendQuestion(lastQuestion);
                    }
                });
            }

            if (form) {
                form.addEventListener('submit', function(event) {
                    event.preventDefault();
                    if (inFlight || !input) {
                        return;
                    }

                    var question = input.value.trim();
                    if (!question) {
                        setError(strings.emptyQuestion, false);
                        return;
                    }
                    if (question.length > maxLength) {
                        setError(strings.tooLong, false);
                        return;
                    }

                    sendQuestion(question);
                });
            }
        }
    };
});
