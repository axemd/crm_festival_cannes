import { Controller } from '@hotwired/stimulus';


export default class extends Controller {
    static targets = ["messages", "input", "sendBtn", "debugPanel", "debugToggle"];
    static values = {
        askUrl: String,
        debugUrl: String,
        env: String
    }

    connect() {
        this.isLoading = false;
        this.debugMode = this.envValue === 'dev';

        if (this.hasInputTarget) {
            this.inputTarget.focus();
        }

        if (this.hasDebugPanelTarget) {
            this.debugPanelTarget.classList.toggle('active', this.debugMode);
        }

        this.scrollToBottom();
    }

    toggleDebug() {
        this.debugMode = !this.debugMode;
        this.debugPanelTarget.classList.toggle('active', this.debugMode);
    }

    async sendMessage() {
        const message = this.inputTarget.value.trim();
        if (this.isLoading || !message) return;

        this.isLoading = true;
        this.sendBtnTarget.disabled = true;

        this.addMessage(message, 'user');
        this.inputTarget.value = '';

        const typingIndicator = this.createTypingIndicator();
        this.messagesTarget.appendChild(typingIndicator);
        this.scrollToBottom();

        try {
            const response = await fetch(this.askUrlValue, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ message: message }),
            });

            const data = await response.json();

            typingIndicator.remove();

            if (data.response && data.response.message) {
                this.addMessage(data.response.message, 'bot');
            } else {
                this.addMessage("Désolé, une erreur s'est produite.", 'bot');
            }

            const debugData = await this.fetchDebug(message);
            this.renderDebug(debugData);

        } catch (error) {
            typingIndicator.remove();
            this.addMessage("❌ Erreur de connexion au serveur.", 'bot');
            console.error('Error:', error);
        }

        this.isLoading = false;
        this.sendBtnTarget.disabled = false;

        this.inputTarget.focus();
    }

    handleKeypress(event) {
        if (event.key === 'Enter') {
            this.sendMessage();
        }
    }

    sendSuggestion(event) {

        const button = event.currentTarget;
        const message = button.dataset.message;

        this.inputTarget.value = message;
        this.sendMessage();
    }

    async fetchDebug(message) {
        try {
            const response = await fetch(this.debugUrlValue, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ message: message }),
            });
            return await response.json();
        } catch (e) {
            return { error: 'Debug not available' };
        }
    }

    renderDebug(debugData) {
        if (!this.hasDebugPanelTarget) return;

        if (debugData.error) {
            this.debugPanelTarget.innerHTML = `<div class="debug-item">Erreur debug: ${debugData.error}</div>`;
            return;
        }

        const top3 = (debugData.top3_intents || [])
            .map((item) => `<div class="debug-item">- ${item.intent}: <strong>${item.score}</strong></div>`)
            .join('');

        const signals = (debugData.typed_signals || [])
            .slice(0, 30)
            .map((signal) => {
                const label = signal.entity_label ? ` (${signal.entity_label})` : '';
                const intent = signal.intent ? ` -> ${signal.intent}` : '';
                return `<div class="debug-item">[${signal.type}${label}] ${this.escapeHtml(String(signal.value || ''))}${intent}</div>`;
            })
            .join('');

        const parameters = debugData.parameters || {};
        const metadata = debugData.metadata || {};

        this.debugPanelTarget.innerHTML = `
            <div class="debug-section">
                <div class="debug-title">Intent selectionne</div>
                <div class="debug-item"><strong>${debugData.selected_intent || 'unknown'}</strong> (confidence=${debugData.confidence ?? 0})</div>
                <div class="debug-item">Methode: ${debugData.classification_method || 'unknown'}</div>
                <div class="debug-item">Raison: ${this.escapeHtml(debugData.reason || '')}</div>
                <div class="debug-item">Ambigu: ${debugData.is_ambiguous ? 'oui' : 'non'}</div>
            </div>
            <div class="debug-section">
                <div class="debug-title">Top intents</div>
                ${top3 || '<div class="debug-item">Aucun score</div>'}
            </div>
            <div class="debug-section">
                <div class="debug-title">Signaux (keywords / patterns / entities)</div>
                ${signals || '<div class="debug-item">Aucun signal</div>'}
            </div>
            <div class="debug-section">
                <div class="debug-title">Parametres extraits</div>
                <div class="debug-item">date: ${parameters.date || 'null'}</div>
                <div class="debug-item">time: ${parameters.time || 'null'}</div>
                <div class="debug-item">time_start: ${parameters.time_start || 'null'}</div>
                <div class="debug-item">time_end: ${parameters.time_end || 'null'}</div>
                <div class="debug-item">film: ${this.escapeHtml(parameters.film || 'null')}</div>
                <div class="debug-item">location: ${this.escapeHtml(parameters.location || 'null')}</div>
                <div class="debug-item">time_context: ${parameters.time_context || 'null'}</div>
            </div>
            <div class="debug-section">
                <div class="debug-title">Meta NER / Gazetteer</div>
                <div class="debug-item">ner_used: ${metadata.ner_used ? 'true' : 'false'}</div>
                <div class="debug-item">gazetteer_sync_triggered: ${metadata.gazetteer_sync_triggered ? 'true' : 'false'}</div>
            </div>
        `;
    }

    escapeHtml(value) {
        return value
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    addMessage(text, type) {
        const messageDiv = document.createElement('div');
        messageDiv.className = `message ${type}`;

        const bubble = document.createElement('div');
        bubble.className = 'message-bubble';
        bubble.innerHTML = text.replace(/\n/g, '<br>');

        const time = document.createElement('span');
        time.className = 'message-time';
        time.textContent = new Date().toLocaleTimeString('fr-FR', { hour: '2-digit', minute: '2-digit' });

        messageDiv.appendChild(bubble);
        messageDiv.appendChild(time);
        this.messagesTarget.appendChild(messageDiv);

        this.scrollToBottom();
    }

    createTypingIndicator() {
        const div = document.createElement('div');
        div.className = 'typing-indicator active';
        div.innerHTML = '<span></span><span></span><span></span>';
        return div;
    }

    scrollToBottom() {
        this.messagesTarget.scrollTop = this.messagesTarget.scrollHeight;
    }
}
