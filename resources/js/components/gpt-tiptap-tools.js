const pendingEditors = new WeakSet()

function notify(title, status, message) {
    if (!title || !window.FilamentNotification) {
        return
    }

    const notification = new window.FilamentNotification().title(title).status(status)
    if (message) {
        notification.body(message)
    }
    notification.send()
}

export async function runTipTapAiAction(editor, snapshot, wire, settings) {
    if (editor.isDestroyed || !editor.isEditable || pendingEditors.has(editor)) {
        return
    }

    const { doc, selection } = snapshot
    if (!doc.eq(editor.state.doc)) {
        notify(settings.warningTitle, 'warning', settings.staleMessage)
        return
    }

    const { from, to, empty } = selection
    const browserSelection = window.getSelection()
    const selectsOutsideEditor = browserSelection && !browserSelection.isCollapsed
        && (!editor.view.dom.contains(browserSelection.anchorNode)
            || !editor.view.dom.contains(browserSelection.focusNode))
    const text = settings.onSelected
        ? (empty || selectsOutsideEditor ? '' : doc.textBetween(from, to, '\n'))
        : editor.getHTML()

    if (!text.trim()) {
        notify(settings.warningTitle, 'warning', settings.emptyMessage)
        return
    }

    pendingEditors.add(editor)

    try {
        const result = await wire.callSchemaComponentMethod(settings.key, 'runTipTapAiAction', [settings.action, text])

        if (!result?.status) {
            notify(settings.errorTitle, 'danger', result?.message)
            return
        }

        if (editor.isDestroyed || !editor.isEditable || !doc.eq(editor.state.doc)) {
            notify(settings.warningTitle, 'warning', settings.staleMessage)
            return
        }

        const reply = typeof result.message === 'string'
            ? new DOMParser().parseFromString(result.message, 'text/html').body.textContent
            : ''
        if (!reply.trim()) {
            notify(settings.errorTitle, 'danger', settings.emptyReplyMessage)
            return
        }

        if (settings.onSelected) {
            // One transaction preserves the selection's marks and supports undo.
            editor.commands.command(({ tr }) => {
                tr.insertText(reply, from, to)
                return true
            })
        } else {
            editor.commands.setContent(result.message, { emitUpdate: true })
        }

        notify(settings.successTitle, 'success')
    } catch {
        notify(settings.errorTitle, 'danger')
    } finally {
        pendingEditors.delete(editor)
    }
}
