/**
 * SPDX-FileCopyrightText: 2026 Adam Monsen <haircut@gmail.com>
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

// Conversation logic with no Vue or DOM in it, so `just test-js` can test it
// with plain Node. Shapes are what GET /apps/fonzie/inbox returns.

/**
 * Puts each unsent (outbox) message into its conversation as `pending`,
 * creating conversations for new participants, newest activity first.
 * An outbox item's participants come back from the server sorted and
 * normalized, so they join with the same key.
 */
export function withOutbox(conversations, outbox) {
	const byKey = new Map(conversations.map((c) => [c.key, { ...c, pending: [] }]))
	for (const item of outbox) {
		const key = item.participants.join(',')
		if (!byKey.has(key)) {
			byKey.set(key, { key, participants: item.participants, names: {}, messages: [], pending: [] })
		}
		byKey.get(key).pending.push(item)
	}

	return [...byKey.values()].sort((a, b) => lastActivity(b) - lastActivity(a))
}

function lastActivity(conversation) {
	const lastMessage = conversation.messages.at(-1)?.sentAt ?? 0
	const lastPending = conversation.pending.at(-1)?.createdAt ?? 0
	return Math.max(lastMessage, lastPending)
}

/** @param nameFor (address) => contact name, or null */
export function title(conversation, nameFor) {
	return conversation.participants.map((address) => nameFor(address) ?? address).join(', ')
}

export function preview(conversation) {
	const lastPending = conversation.pending.at(-1)
	if (lastPending) {
		return `${lastPending.status === 'failed' ? 'Failed' : 'Sending'}: ${summary(lastPending)}`
	}

	const lastMessage = conversation.messages.at(-1)
	return lastMessage ? summary(lastMessage) : ''
}

// iPhones send reactions ("tapbacks") to non-iPhones as plain text, e.g.
// `Loved “see you soon”`. Newer iOS also sends `Reacted 🎉 to “…”`, and some
// phones send just `🎉 to “…”`, with zero-width spaces (U+200B) around the emoji
// and hair spaces (U+200A) inside the quotes. The characters after the emoji keep
// skin tones and multi-part emoji together.
const REACTION_EMOJI = {
	Liked: '👍',
	Loved: '❤️',
	Disliked: '👎',
	'Laughed at': '😂',
	Emphasized: '‼️',
	Questioned: '❓',
}
const REACTION = new RegExp(`^\\s*(?:(${Object.keys(REACTION_EMOJI).join('|')})|(?:Reacted )?\u200B?(\\p{Extended_Pictographic}[^\\s\u200B]*)\u200B? to) [“"]\\s*(.*?)\\s*[”"]\\s*$`, 'su')

/** @returns {{emoji: string, quoted: string} | null} */
export function reaction(body) {
	const match = REACTION.exec(body ?? '')
	if (!match) {
		return null
	}
	const [, verb, emoji, quoted] = match
	return { emoji: emoji ?? REACTION_EMOJI[verb], quoted }
}

/**
 * Gives each message a `reactions` list and moves reaction texts into the
 * list of the most recent earlier message they quote. A reaction whose
 * message isn't found stays as an ordinary message.
 */
export function withReactions(messages) {
	const result = []
	for (const message of messages) {
		const r = reaction(message.body)
		const target = r && result.findLast((m) => m.body === r.quoted)
		if (target) {
			target.reactions.push({ emoji: r.emoji, sender: message.sender, direction: message.direction })
		} else {
			result.push({ ...message, reactions: [] })
		}
	}
	return result
}

/** A message's text (reactions as emoji), or a note about its attachments if it has no text. */
export function summary(message) {
	const r = reaction(message.body)
	if (r) {
		return `${r.emoji} “${r.quoted}”`
	}
	if (message.body) {
		return message.body
	}
	if (message.attachments.length === 1) {
		return `📎 ${message.attachments[0].name || message.attachments[0].contentType}`
	}
	if (message.attachments.length > 1) {
		return `📎 ${message.attachments.length} attachments`
	}
	return ''
}
