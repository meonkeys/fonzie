/**
 * SPDX-FileCopyrightText: 2026 Adam Monsen <haircut@gmail.com>
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

import assert from 'node:assert/strict'
import { test } from 'node:test'
import { preview, reaction, title, withOutbox } from '../../src/conversations.mjs'

const message = (sentAt, body = 'hi', attachments = []) => ({ sentAt, body, attachments, direction: 'in' })
const conversation = (key, messages) => ({ key, participants: key.split(','), names: {}, messages })
const pending = (id, participants, createdAt, body = 'out') => ({ id, participants, createdAt, body, attachments: [], status: 'queued', error: null })

test('unsent messages join their conversation', () => {
	const [c] = withOutbox([conversation('+1555', [message(100)])], [pending(1, ['+1555'], 200)])

	assert.deepEqual(c.pending.map((p) => p.id), [1])
})

test('unsent messages to new participants start a conversation', () => {
	const conversations = withOutbox([], [pending(1, ['+1555', '+1666'], 200)])

	assert.equal(conversations[0].key, '+1555,+1666')
	assert.deepEqual(conversations[0].messages, [])
})

test('most recent activity comes first, unsent messages included', () => {
	const conversations = withOutbox(
		[conversation('+1555', [message(300)]), conversation('+1666', [message(100)])],
		[pending(1, ['+1666'], 400)],
	)

	assert.deepEqual(conversations.map((c) => c.key), ['+1666', '+1555'])
})

test('title lists everyone, by name where known', () => {
	const nameFor = (address) => ({ '+1555': 'Ann' })[address] ?? null

	assert.equal(title({ participants: ['+1555', '+1666'] }, nameFor), 'Ann, +1666')
})

test('preview describes attachment-only messages', () => {
	const photo = { contentType: 'image/jpeg', name: 'cat.jpg' }

	assert.equal(preview({ messages: [message(1, '', [photo])], pending: [] }), '📎 cat.jpg')
	assert.equal(preview({ messages: [message(1, '', [photo, photo])], pending: [] }), '📎 2 attachments')
})

test('preview shows the newest unsent message and its state', () => {
	const failed = { ...pending(1, ['+1555'], 200, 'hello'), status: 'failed' }

	assert.equal(preview({ messages: [message(100)], pending: [failed] }), 'Failed: hello')
})

test('reactions from iPhones read as an emoji and what they react to', () => {
	assert.deepEqual(reaction('Loved “see you soon”'), { emoji: '❤️', quoted: 'see you soon' })
	assert.deepEqual(reaction('Laughed at "ha"'), { emoji: '😂', quoted: 'ha' })
	assert.deepEqual(reaction('Reacted 🎉 to “we won”'), { emoji: '🎉', quoted: 'we won' })
})

test('ordinary messages are not reactions', () => {
	assert.equal(reaction('Liked it, thanks'), null)
	assert.equal(reaction('Loved “the movie” and the popcorn'), null)
})

test('preview shows reactions as emoji', () => {
	assert.equal(preview({ messages: [message(1, 'Liked “hi”')], pending: [] }), '👍 “hi”')
})
