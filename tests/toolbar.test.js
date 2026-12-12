import assert from 'node:assert/strict'
import { test } from 'node:test'
import trixEditor from '../resources/js/components/gpt-trix-editor.js'

function setup(t, selectionInsideEditor = true) {
    const root = {}
    const node = {}
    const calls = []
    const replacements = []
    let range = [11, 21]
    let document = { text: 'Keep this, old phrase, and keep that.' }

    const editor = {
        getDocument: () => document,
        getSelectedRange: () => range,
        setSelectedRange: value => { range = value },
        recordUndoEntry() {},
        insertHTML: content => replacements.push({ range, content }),
    }
    const trix = { editor, id: 'custom-editor', contains: () => selectionInsideEditor }

    globalThis.window = {
        getSelection: () => ({
            isCollapsed: false,
            anchorNode: node,
            focusNode: node,
            toString: () => 'old phrase',
        }),
        Livewire: { hook: () => () => {} },
    }
    globalThis.document = { activeElement: null }
    t.after(() => {
        delete globalThis.window
        delete globalThis.document
    })

    const component = Object.assign(trixEditor({ statePath: 'data.content' }), {
        $refs: { trix },
        $wire: {
            $el: root,
            dispatchFormEvent: async (...args) => calls.push(args),
        },
        $nextTick: callback => callback(),
    })
    const receive = (target = root, content = 'better phrase') => {
        component.applyGptResult({ target, detail: { statePath: 'data.content', content } })
    }

    return {
        component, calls, replacements, receive,
        moveSelection: () => { range = [0, 9] },
        editDocument: () => { document = { text: 'User edit, old phrase, and keep that.' } },
    }
}

test('a selected-text reply uses the original range and is scoped to the originating form', async t => {
    const fixture = setup(t)
    const pending = fixture.component.runGptAction('run_on_selected_text', true)
    assert.deepEqual(fixture.calls, [
        ['gptTrixEditor::execute', 'data.content', 'custom-editor', 'run_on_selected_text', 'old phrase'],
    ])

    fixture.moveSelection()
    fixture.receive({})
    assert.deepEqual(fixture.replacements, [])

    fixture.receive()
    assert.deepEqual(fixture.replacements, [{ range: [11, 21], content: 'better phrase' }])
    await pending
    assert.equal(fixture.component.pendingAction, null)
})

test('a reply is discarded if the document changes while the request is pending', async t => {
    const fixture = setup(t)
    const pending = fixture.component.runGptAction('run_on_selected_text', true)

    fixture.editDocument()
    fixture.receive()

    assert.deepEqual(fixture.replacements, [])
    await pending
})

test('text selected outside the editor is excluded from the request', async t => {
    const fixture = setup(t, false)

    await fixture.component.runGptAction('run_on_selected_text', true)

    assert.equal(fixture.calls[0][4], '')
})
