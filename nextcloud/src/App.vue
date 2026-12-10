<!--
SPDX-FileCopyrightText: 2026 Adam Monsen <haircut@gmail.com>
SPDX-License-Identifier: AGPL-3.0-or-later
-->
<template>
	<NcContent app-name="fonzie">
	<NcAppContent>
		<div class="fonzie">
			<aside class="fonzie__conversations">
				<div class="fonzie__new">
					<NcButton wide @click="startNewConversation">
						New message
					</NcButton>
				</div>

				<ul>
					<li
						v-for="conversation in allConversations"
						:key="conversation.key"
						:class="{ 'fonzie__conversation--active': conversation.key === selectedKey }"
						@click="selectConversation(conversation.key)">
						<strong>{{ titleOf(conversation) }}</strong>
						<div class="fonzie__preview">{{ previewOf(conversation) }}</div>
					</li>
				</ul>
			</aside>

			<section class="fonzie__thread">
				<div v-if="composingNew" class="fonzie__recipients">
					<span v-for="(recipient, i) in draftRecipients" :key="recipient.address" class="fonzie__recipient">
						{{ recipient.name ?? recipient.address }}
						<button type="button" class="fonzie__remove-attachment" title="Remove" @click="draftRecipients.splice(i, 1)">
							✕
						</button>
					</span>
					<div class="fonzie__new">
						<input
							ref="recipientInput"
							v-model="recipientQuery"
							placeholder="To: name or number (Enter adds it)"
							@focus="showSuggestions = true"
							@blur="showSuggestions = false"
							@keydown="onRecipientKey">
						<ul v-if="showSuggestions && suggestions.length" class="fonzie__suggestions">
							<li
								v-for="suggestion in suggestions"
								:key="suggestion.address"
								@mousedown.prevent="addRecipient(suggestion)">
								<strong>{{ suggestion.name ?? suggestion.address }}</strong>
								<span v-if="suggestion.name" class="fonzie__suggestion-address">{{ suggestion.address }}</span>
							</li>
						</ul>
					</div>
				</div>
				<h2 v-else-if="selectedConversation" class="fonzie__thread-title">
					{{ titleOf(selectedConversation) }}
				</h2>

				<ul v-if="selectedConversation" ref="messages" class="fonzie__messages">
					<template v-for="(message, index) in threadMessages" :key="message.phoneId">
						<li v-if="isNewDay(threadMessages, index)" class="fonzie__day-separator">
							{{ formatDaySeparator(message.sentAt) }}
						</li>
						<li :class="['fonzie__message--' + message.direction, { 'fonzie__message--reacted': message.reactions.length }]">
							<span v-if="isGroup && message.direction === 'in'" class="fonzie__sender">
								{{ nameFor(message.sender) ?? message.sender }}
							</span>
							<Attachments :attachments="message.attachments" />
							<span v-if="message.body" class="fonzie__message-body">{{ message.body }}</span>
							<span class="fonzie__message-time">{{ formatTime(message.sentAt) }}</span>
							<span v-if="message.reactions.length" class="fonzie__reactions">
								<span
									v-for="(r, i) in message.reactions"
									:key="i"
									:title="r.direction === 'out' ? 'You' : (nameFor(r.sender) ?? r.sender)">{{ r.emoji }}</span>
							</span>
						</li>
					</template>
					<li
						v-for="item in selectedConversation.pending"
						:key="'outbox-' + item.id"
						class="fonzie__message--out fonzie__message--pending">
						<Attachments :attachments="item.attachments" />
						<span v-if="item.body" class="fonzie__message-body">{{ item.body }}</span>
						<span v-if="item.status === 'failed'" class="fonzie__message-time fonzie__error">
							Not sent: {{ item.error }}
						</span>
						<span v-else class="fonzie__message-time">Sending…</span>
					</li>
				</ul>
				<p v-else-if="loading">
					Loading…
				</p>
				<p v-else-if="!composingNew">
					Select a conversation, or start one with "New message".
				</p>

				<p v-if="sendError" class="fonzie__error">
					{{ sendError }}
				</p>

				<form v-if="selectedConversation || composingNew" class="fonzie__compose" @submit.prevent="send">
					<div class="fonzie__compose-fields">
						<ul v-if="draftAttachments.length" class="fonzie__draft-attachments">
							<li v-for="(attachment, i) in draftAttachments" :key="i">
								{{ attachment.name }}
								<button type="button" class="fonzie__remove-attachment" @click="draftAttachments.splice(i, 1)">
									✕
								</button>
							</li>
						</ul>
						<textarea
							ref="body"
							v-model="draftBody"
							placeholder="Message"
							rows="1"
							@keydown.enter.exact.prevent="send"
							@input="growBody" />
					</div>
					<input
						ref="fileInput"
						type="file"
						multiple
						class="fonzie__file-input"
						title="Attach a file"
						@change="onFilesSelected">
					<NcButton type="submit" :disabled="sending">
						Send
					</NcButton>
				</form>
			</section>
		</div>
	</NcAppContent>
	</NcContent>
</template>

<script>
import axios from '@nextcloud/axios'
import { generateUrl } from '@nextcloud/router'
import NcAppContent from '@nextcloud/vue/components/NcAppContent'
import NcButton from '@nextcloud/vue/components/NcButton'
import NcContent from '@nextcloud/vue/components/NcContent'
import Attachments from './Attachments.vue'
import { preview, title, withOutbox, withReactions } from './conversations.mjs'

const POLL_MILLIS = 15000
/** While something is waiting to be sent, check more often so its status updates promptly. */
const POLL_PENDING_MILLIS = 3000

export default {
	name: 'App',

	components: {
		Attachments,
		NcAppContent,
		NcButton,
		NcContent,
	},

	data() {
		return {
			conversations: [],
			outbox: [],
			contacts: [],
			selectedKey: null,
			composingNew: false,
			draftRecipients: [],
			recipientQuery: '',
			showSuggestions: false,
			draftBody: '',
			draftAttachments: [],
			loading: true,
			sending: false,
			sendError: null,
			pollHandle: null,
		}
	},

	computed: {
		allConversations() {
			return withOutbox(this.conversations, this.outbox)
		},

		selectedConversation() {
			return this.allConversations.find((c) => c.key === this.selectedKey) ?? null
		},

		threadMessages() {
			return withReactions(this.selectedConversation?.messages ?? [])
		},

		isGroup() {
			return this.selectedConversation?.participants.length > 1
		},

		hasPending() {
			return this.outbox.some((item) => item.status !== 'failed')
		},

		/** Contacts, plus people from 1:1 conversations who aren't contacts. */
		suggestions() {
			const query = this.recipientQuery.trim().toLowerCase()
			if (query === '') {
				return []
			}

			const byAddress = new Map()
			for (const c of this.conversations.filter((c) => c.participants.length === 1)) {
				byAddress.set(c.participants[0], { address: c.participants[0], name: this.nameFor(c.participants[0]) })
			}
			for (const contact of this.contacts) {
				byAddress.set(contact.address, contact)
			}
			const chosen = new Set(this.draftRecipients.map((r) => r.address))

			return [...byAddress.values()]
				.filter((c) => !chosen.has(c.address))
				.filter((c) => (c.name ?? '').toLowerCase().includes(query) || c.address.includes(query))
				.slice(0, 8)
		},
	},

	mounted() {
		this.loadContacts()
		this.poll()
	},

	beforeUnmount() {
		clearTimeout(this.pollHandle)
	},

	methods: {
		async poll() {
			try {
				await this.loadConversations()
			} finally {
				this.pollHandle = setTimeout(() => this.poll(), this.hasPending ? POLL_PENDING_MILLIS : POLL_MILLIS)
			}
		},

		async loadConversations() {
			const response = await axios.get(generateUrl('/apps/fonzie/inbox'))
			const hadMessages = this.selectedConversation?.messages.length ?? 0
			this.conversations = response.data.conversations
			this.outbox = response.data.outbox
			if (this.selectedKey === null && !this.composingNew && this.allConversations.length > 0) {
				this.selectConversation(this.allConversations[0].key)
			} else if ((this.selectedConversation?.messages.length ?? 0) > hadMessages) {
				this.scrollToBottom()
			}
			this.loading = false
		},

		async loadContacts() {
			const response = await axios.get(generateUrl('/apps/fonzie/contacts'))
			this.contacts = response.data
		},

		titleOf(conversation) {
			return title(conversation, this.nameFor)
		},

		previewOf(conversation) {
			return preview(conversation)
		},

		nameFor(address) {
			for (const conversation of this.conversations) {
				if (conversation.names[address]) {
					return conversation.names[address]
				}
			}
			return this.contacts.find((c) => c.address === address)?.name ?? null
		},

		selectConversation(key) {
			this.selectedKey = key
			this.composingNew = false
			this.sendError = null
			this.scrollToBottom()
		},

		startNewConversation() {
			this.selectedKey = null
			this.composingNew = true
			this.draftRecipients = []
			this.recipientQuery = ''
			this.sendError = null
			this.$nextTick(() => this.$refs.recipientInput?.focus())
		},

		addRecipient(recipient) {
			if (!this.draftRecipients.some((r) => r.address === recipient.address)) {
				this.draftRecipients.push(recipient)
			}
			this.recipientQuery = ''
		},

		onRecipientKey(event) {
			if (event.key === 'Enter' || event.key === ',') {
				event.preventDefault()
				this.addTypedRecipient()
			} else if (event.key === 'Escape') {
				this.showSuggestions = false
			} else if (event.key === 'Backspace' && this.recipientQuery === '') {
				this.draftRecipients.pop()
			}
		},

		/** Adds the top suggestion, or else whatever was typed (the server checks it's a number). */
		addTypedRecipient() {
			const typed = this.recipientQuery.trim()
			if (typed === '') {
				return
			}
			this.addRecipient(this.suggestions[0] ?? { address: typed, name: null })
		},

		async send() {
			const recipients = this.composingNew
				? this.draftRecipients.map((r) => r.address)
				: this.selectedConversation?.participants
			if (!recipients?.length || (this.draftBody.trim() === '' && this.draftAttachments.length === 0)) {
				return
			}

			this.sending = true
			this.sendError = null
			try {
				const response = await axios.post(generateUrl('/apps/fonzie/messages'), {
					participants: recipients,
					body: this.draftBody,
					attachments: this.draftAttachments,
				})
				this.outbox.push(response.data)
				this.selectConversation(response.data.participants.join(','))
			} catch (e) {
				this.sendError = e.response?.data?.error ?? 'Failed to queue the message'
				return
			} finally {
				this.sending = false
			}

			this.draftBody = ''
			this.draftAttachments = []
			if (this.$refs.fileInput) {
				this.$refs.fileInput.value = ''
			}
			this.$nextTick(() => this.growBody())
			clearTimeout(this.pollHandle)
			this.pollHandle = setTimeout(() => this.poll(), POLL_PENDING_MILLIS)
		},

		isNewDay(messages, index) {
			if (index === 0) {
				return true
			}
			return new Date(messages[index - 1].sentAt).toDateString() !== new Date(messages[index].sentAt).toDateString()
		},

		formatDaySeparator(sentAt) {
			return new Date(sentAt).toLocaleDateString(undefined, { weekday: 'short', month: 'short', day: 'numeric' })
		},

		formatTime(sentAt) {
			return new Date(sentAt).toLocaleTimeString(undefined, { hour: 'numeric', minute: '2-digit' })
		},

		scrollToBottom() {
			this.$nextTick(() => {
				const el = this.$refs.messages
				if (el) {
					el.scrollTop = el.scrollHeight
				}
			})
		},

		growBody() {
			const el = this.$refs.body
			if (el) {
				el.style.height = 'auto'
				el.style.height = `${el.scrollHeight}px`
			}
		},

		async onFilesSelected(event) {
			const files = Array.from(event.target.files)
			this.draftAttachments = await Promise.all(files.map((file) => this.readFileAsAttachment(file)))
		},

		readFileAsAttachment(file) {
			return new Promise((resolve, reject) => {
				const reader = new FileReader()
				reader.onload = () => {
					const base64 = reader.result.split(',')[1]
					resolve({ contentType: file.type || 'application/octet-stream', name: file.name, data: base64 })
				}
				reader.onerror = () => reject(reader.error)
				reader.readAsDataURL(file)
			})
		},
	},
}
</script>

<style scoped>
.fonzie {
	display: flex;
	height: 100%;
}

.fonzie__conversations {
	width: 250px;
	border-right: 1px solid var(--color-border);
	overflow-y: auto;
}

.fonzie__new {
	position: relative;
	padding: 8px;
	border-bottom: 1px solid var(--color-border);
}

.fonzie__new input {
	width: 100%;
}

.fonzie__suggestions {
	position: absolute;
	left: 8px;
	right: 8px;
	top: 100%;
	z-index: 1;
	background-color: var(--color-main-background);
	border: 1px solid var(--color-border);
	border-radius: var(--border-radius);
	box-shadow: 0 2px 8px var(--color-box-shadow);
	max-height: 300px;
	overflow-y: auto;
}

.fonzie__suggestions li {
	padding: 8px 12px;
	cursor: pointer;
}

.fonzie__suggestions li:hover {
	background-color: var(--color-background-hover);
}

.fonzie__suggestion-address {
	color: var(--color-text-maxcontrast);
	font-size: 0.9em;
	margin-left: 6px;
}

.fonzie__conversations > ul li {
	padding: 8px 12px;
	cursor: pointer;
}

.fonzie__conversation--active {
	background-color: var(--color-background-hover);
}

.fonzie__preview {
	color: var(--color-text-maxcontrast);
	font-size: 0.9em;
	overflow: hidden;
	text-overflow: ellipsis;
	white-space: nowrap;
}

.fonzie__thread {
	flex: 1;
	display: flex;
	flex-direction: column;
	padding: 12px;
}

.fonzie__messages {
	flex: 1;
	overflow-y: auto;
}

.fonzie__messages li {
	margin-top: 4px;
	margin-bottom: 4px;
	padding: 6px 10px;
	border-radius: 8px;
	max-width: 60%;
}

.fonzie__messages .fonzie__day-separator {
	max-width: none;
	width: 100%;
	text-align: center;
	color: var(--color-text-maxcontrast);
	font-size: 0.85em;
	margin-top: 16px;
}

.fonzie__message-body {
	white-space: pre-wrap;
	overflow-wrap: anywhere;
}

.fonzie__message-time {
	display: block;
	text-align: right;
	font-size: 0.75em;
	color: var(--color-text-maxcontrast);
	margin-top: 2px;
}

.fonzie__message--in {
	background-color: var(--color-background-dark);
}

.fonzie__message--out {
	background-color: var(--color-primary-element-light);
	margin-left: auto;
}

.fonzie__error {
	color: var(--color-error-text);
}

.fonzie__thread-title {
	font-size: 1.1em;
	margin: 0 0 8px;
}

.fonzie__recipients {
	display: flex;
	flex-wrap: wrap;
	align-items: center;
	gap: 6px;
	margin-bottom: 8px;
}

.fonzie__recipients .fonzie__new {
	flex: 1;
	min-width: 200px;
	padding: 0;
	border-bottom: none;
}

.fonzie__recipient {
	background-color: var(--color-primary-element-light);
	border-radius: var(--border-radius-pill);
	padding: 2px 4px 2px 10px;
}

.fonzie__sender {
	display: block;
	font-size: 0.8em;
	font-weight: bold;
	color: var(--color-text-maxcontrast);
}

/* Room below the bubble for the reactions, which hang off its bottom edge. */
.fonzie__messages .fonzie__message--reacted {
	position: relative;
	padding-bottom: 16px;
	margin-bottom: 18px;
}

/* A circle for one reaction, stretching into a pill for several. */
.fonzie__reactions {
	position: absolute;
	right: 8px;
	bottom: -15px;
	min-width: 30px;
	height: 30px;
	padding: 0 4px;
	display: flex;
	align-items: center;
	justify-content: center;
	font-size: 1.2em;
	/* Bubble-colored, ringed in the page color so it looks cut out of the edge. */
	background-color: inherit;
	border: 2px solid var(--color-main-background);
	border-radius: var(--border-radius-pill);
}

.fonzie__message--pending {
	opacity: 0.7;
}

.fonzie__compose {
	display: flex;
	align-items: flex-end;
	gap: 8px;
	/* Stays at the bottom even when there's no message list above it. */
	margin-top: auto;
	padding-top: 12px;
}

.fonzie__compose-fields {
	flex: 1;
}

.fonzie__draft-attachments {
	display: flex;
	flex-wrap: wrap;
	gap: 6px;
	margin-bottom: 4px;
}

.fonzie__draft-attachments li {
	background-color: var(--color-background-dark);
	border-radius: var(--border-radius);
	padding: 2px 6px;
	font-size: 0.85em;
}

.fonzie__remove-attachment {
	border: none;
	background: none;
	cursor: pointer;
	margin-left: 4px;
}

.fonzie__compose textarea {
	width: 100%;
	resize: none;
	max-height: 200px;
	overflow-y: auto;
	line-height: 1.4;
	padding: 6px 10px;
}

.fonzie__file-input {
	max-width: 160px;
}
</style>
