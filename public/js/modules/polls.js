/**
 * Interactive in-chat Polls Module
 */
const PollModule = {
    activePolls: [],

    init() {
        window.PollModule = this;
        this.bindEvents();
    },

    bindEvents() {
        const form = document.getElementById('createPollForm');
        if (form) {
            form.addEventListener('submit', this.handleCreatePollSubmit.bind(this));
        }
    },

    // Add another option field in modal
    addOptionInput() {
        const container = document.getElementById('pollOptionsInputsContainer');
        if (!container) return;

        const count = container.querySelectorAll('input').length + 1;
        const input = document.createElement('input');
        input.type = 'text';
        input.name = 'options[]';
        input.placeholder = `Option ${count}`;
        input.required = true;
        input.className = 'form-input';
        input.style.marginTop = '4px';

        container.appendChild(input);
    },

    // Create Poll AJAX dispatch
    async handleCreatePollSubmit(e) {
        e.preventDefault();
        const btn = document.getElementById('btnSubmitPoll');
        btn.disabled = true;
        btn.textContent = 'Creating...';

        const form = e.target;
        const question = form.question.value;
        const isAnonymous = form.is_anonymous.checked;
        
        const optionInputs = form.querySelectorAll('input[name="options[]"]');
        const options = Array.from(optionInputs).map(i => i.value).filter(val => val.trim() !== '');

        try {
            await API.post('api/polls/create', {
                conversation_id: ChatModule.activeConvoId,
                question: question,
                is_anonymous: isAnonymous,
                options: options
            });

            toggleModal('createPollModal');
            form.reset();
            // Reset option fields back to 2 default
            document.getElementById('pollOptionsInputsContainer').innerHTML = `
                <input type="text" name="options[]" required placeholder="Option 1">
                <input type="text" name="options[]" required placeholder="Option 2">
            `;

            // Immediate sync
            if (window.SyncEngine) window.SyncEngine.sync();
        } catch (err) {
            alert('Failed to create poll: ' + err.message);
        } finally {
            btn.disabled = false;
            btn.textContent = 'Create Poll';
        }
    },

    // Cast vote on option (AJAX POST)
    async castVote(pollId, optionId) {
        try {
            await API.post('api/polls/vote', { poll_id: pollId, option_id: optionId });
            // Immediate sync
            if (window.SyncEngine) window.SyncEngine.sync();
        } catch (err) {
            alert('Could not record vote: ' + err.message);
        }
    },

    /**
     * Render a Poll card inside the chat stream bubble
     */
    renderPollBubble(messageText) {
        // Find matching poll in activePolls cache using question matching
        const lines = messageText.split('\n');
        const questionLine = lines[0].replace('📊 POLL: ', '');
        
        const poll = this.activePolls.find(p => p.question === questionLine);
        if (!poll) {
            // Return plain text fallback if poll cache isn't fetched yet
            return `<div style="font-weight:600;">📊 ${questionLine}</div><div style="font-size:0.8rem; color:var(--text-secondary); margin-top:4px;">Poll loading...</div>`;
        }

        // Calculate total votes across all options
        const totalVotes = poll.options.reduce((sum, opt) => sum + parseInt(opt.vote_count), 0);

        let html = `
            <div class="poll-chat-card">
                <div class="poll-question">📊 ${poll.question}</div>
                <div style="display:flex; flex-direction:column; gap:10px;">
        `;

        poll.options.forEach(opt => {
            const pct = totalVotes > 0 ? Math.round((parseInt(opt.vote_count) / totalVotes) * 100) : 0;
            const votedClass = opt.voted_by_me > 0 ? 'voted' : '';
            const checkMark = opt.voted_by_me > 0 ? '✓' : '';

            // Draw voters list if not anonymous
            let votersAvatars = '';
            if (poll.is_anonymous == 0 && opt.voters && opt.voters.length > 0) {
                let list = opt.voters.map(v => v.name).join(', ');
                votersAvatars = `
                    <div style="display:flex; margin-top:4px; font-size:0.7rem; color:var(--text-muted);" title="${list}">
                        Voted: ${list}
                    </div>
                `;
            }

            html += `
                <div class="poll-option-row" onclick="window.PollModule.castVote(${poll.id}, ${opt.id})">
                    <div class="poll-option-flex">
                        <span style="font-weight:550; color:var(--text-primary);">${opt.option_text} ${checkMark}</span>
                        <span style="font-weight:bold; color:var(--text-secondary);">${pct}% (${opt.vote_count})</span>
                    </div>
                    <div class="poll-bar-bg ${votedClass}">
                        <div class="poll-bar-fill" style="width: ${pct}%;"></div>
                    </div>
                    ${votersAvatars}
                </div>
            `;
        });

        html += `
                </div>
                <div class="poll-meta">
                    <span>${totalVotes} votes total • ${poll.is_anonymous > 0 ? 'Anonymous' : 'Public Results'}</span>
                </div>
            </div>
        `;

        return html;
    }
};

// Bind additional helpers to window
function addPollOptionInputField() {
    if (window.PollModule) window.PollModule.addOptionInput();
}

document.addEventListener('DOMContentLoaded', () => {
    PollModule.init();
});
