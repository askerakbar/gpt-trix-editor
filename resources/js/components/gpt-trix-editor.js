export default function trixEditor({ state, statePath, richEditorSrc, successTitle, staleTitle }) {
    return {
        state,
        pendingAction: null,

        async init() {
            // Filament's rich editor module registers and configures Trix.
            await import(richEditorSrc)

            this.$refs.trixValue.value = this.state
            this.$refs.trix.editor?.loadHTML(this.state ?? '')

            this.$watch('state', () => {
                if (document.activeElement === this.$refs.trix) {
                    return
                }
                this.$refs.trixValue.value = this.state
                this.$refs.trix.editor?.loadHTML(this.state ?? '')
            })
        },
        async runGptAction(action, onSelected) {
            const trix = this.$refs.trix
            const editor = trix.editor
            if (this.pendingAction || !editor) {
                return
            }

            const selection = window.getSelection()
            const hasSelection = onSelected && selection && !selection.isCollapsed
                && trix.contains(selection.anchorNode) && trix.contains(selection.focusNode)
            const selectedText = hasSelection ? selection.toString() : ''

            this.pendingAction = {
                action,
                document: JSON.stringify(editor.getDocument()),
                range: hasSelection ? editor.getSelectedRange().slice() : null,
            }

            const eventName = 'gptTrixEditor::execute'
            const stopWatching = window.Livewire.hook('commit', ({ component, commit, fail }) => {
                if (component.el === this.$wire.$el && commit.calls.some(({ method, params }) =>
                    method === 'dispatchFormEvent' && params[0] === eventName && params[1] === statePath
                )) {
                    stopWatching()
                    fail(() => { this.pendingAction = null })
                }
            })

            try {
                await this.$wire.dispatchFormEvent(eventName, statePath, trix.id, action, selectedText)
            } finally {
                stopWatching()
                // Livewire dispatches the response events after resolving the call.
                this.$nextTick(() => { this.pendingAction = null })
            }
        },
        applyGptResult(event) {
            const { content, statePath: updatedPath } = event.detail
            const action = this.pendingAction
            if (!action || updatedPath !== statePath || event.target !== this.$wire.$el || !content?.trim()) {
                return
            }

            const editor = this.$refs.trix.editor
            if (JSON.stringify(editor.getDocument()) !== action.document) {
                this.notify(staleTitle, 'warning')
                return
            }

            const activeElement = document.activeElement
            editor.setSelectedRange(action.range ?? [0, editor.getDocument().getLength()])
            editor.recordUndoEntry(content)
            editor.insertHTML(content)
            activeElement?.focus()
            this.notify(successTitle, 'success')
        },
        notify(title, status) {
            if (title && window.FilamentNotification) {
                new window.FilamentNotification().title(title).status(status).send()
            }
        },
    }
}
