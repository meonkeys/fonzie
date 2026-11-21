<template>
	<NcContent app-name="nct">
	<NcAppContent>
		<div class="nct">
			<aside class="nct__conversations">
				<ul>
					<li
						v-for="conversation in conversations"
						:key="conversation.address"
						:class="{ 'nct__conversation--active': conversation.address === selectedAddress }"
						@click="selectConversation(conversation.address)">
						<strong>{{ conversation.name ?? conversation.address }}</strong>
						<div class="nct__preview">{{ latestBody(conversation) }}</div>
					</li>
				</ul>
			</aside>

			<section class="nct__thread">
				<ul v-if="selectedConversation" ref="messages" class="nct__messages">
					<template v-for="(message, index) in selectedConversation.messages" :key="index">
						<li v-if="isNewDay(selectedConversation.messages, index)" class="nct__day-separator">
							{{ formatDaySeparator(message.sentAt) }}
						</li>
						<li :class="'nct__message--' + message.direction">
							<span class="nct__message-body">{{ message.body }}</span>
							<span class="nct__message-time">{{ formatTime(message.sentAt) }}</span>
						</li>
					</template>
				</ul>
				<p v-else-if="loading">
					Loading…
				</p>
				<p v-else>
					Select a conversation, or start a new one below.
				</p>

				<p v-if="sendError" class="nct__error">
					{{ sendError }}
				</p>

				<form class="nct__compose" @submit.prevent="send">
					<input v-model="draftAddress" placeholder="Phone number" required>
					<input v-model="draftBody" placeholder="Message" required>
					<NcButton type="submit">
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

export default {
	name: 'App',

	components: {
		NcAppContent,
		NcButton,
		NcContent,
	},

	data() {
		return {
			conversations: [],
			selectedAddress: null,
			draftAddress: '',
			draftBody: '',
			loading: true,
			sendError: null,
			pollHandle: null,
		}
	},

	computed: {
		selectedConversation() {
			return this.conversations.find((c) => c.address === this.selectedAddress) ?? null
		},
	},

	mounted() {
		this.loadConversations()
		this.pollHandle = setInterval(() => this.loadConversations(), 15000)
	},

	beforeUnmount() {
		clearInterval(this.pollHandle)
	},

	methods: {
		latestBody(conversation) {
			return conversation.messages[conversation.messages.length - 1].body
		},

		isNewDay(messages, index) {
			if (index === 0) {
				return true
			}
			const previousDay = new Date(messages[index - 1].sentAt * 1000).toDateString()
			const currentDay = new Date(messages[index].sentAt * 1000).toDateString()
			return previousDay !== currentDay
		},

		formatDaySeparator(sentAt) {
			const date = new Date(sentAt * 1000)
			return date.toLocaleDateString(undefined, { weekday: 'short', month: 'short', day: 'numeric' })
		},

		formatTime(sentAt) {
			return new Date(sentAt * 1000).toLocaleTimeString(undefined, { hour: 'numeric', minute: '2-digit' })
		},

		selectConversation(address) {
			this.selectedAddress = address
			this.draftAddress = address
			this.scrollToBottom()
		},

		scrollToBottom() {
			this.$nextTick(() => {
				const el = this.$refs.messages
				if (el) {
					el.scrollTop = el.scrollHeight
				}
			})
		},

		async loadConversations() {
			const response = await axios.get(generateUrl('/apps/nct/inbox'))
			this.conversations = response.data
			if (this.selectedAddress === null && this.conversations.length > 0) {
				this.selectConversation(this.conversations[0].address)
			}
			this.loading = false
		},

		async send() {
			this.sendError = null
			try {
				await axios.post(generateUrl('/apps/nct/messages'), {
					address: this.draftAddress,
					body: this.draftBody,
				})
			} catch (e) {
				this.sendError = e.response?.data?.error ?? 'Failed to send message'
				return
			}
			this.selectedAddress = this.draftAddress
			this.draftBody = ''
			await this.loadConversations()
		},
	},
}
</script>

<style scoped>
.nct {
	display: flex;
	height: 100%;
}

.nct__conversations {
	width: 250px;
	border-right: 1px solid var(--color-border);
	overflow-y: auto;
}

.nct__conversations li {
	padding: 8px 12px;
	cursor: pointer;
}

.nct__conversation--active {
	background-color: var(--color-background-hover);
}

.nct__preview {
	color: var(--color-text-maxcontrast);
	font-size: 0.9em;
	overflow: hidden;
	text-overflow: ellipsis;
	white-space: nowrap;
}

.nct__thread {
	flex: 1;
	display: flex;
	flex-direction: column;
	padding: 12px;
}

.nct__messages {
	flex: 1;
	overflow-y: auto;
}

.nct__messages li {
	margin-top: 4px;
	margin-bottom: 4px;
	padding: 6px 10px;
	border-radius: 8px;
	max-width: 60%;
}

.nct__messages .nct__day-separator {
	max-width: none;
	width: 100%;
	text-align: center;
	color: var(--color-text-maxcontrast);
	font-size: 0.85em;
	margin-top: 16px;
}

.nct__message-time {
	display: block;
	text-align: right;
	font-size: 0.75em;
	color: var(--color-text-maxcontrast);
	margin-top: 2px;
}

.nct__message--in {
	background-color: var(--color-background-dark);
}

.nct__message--out {
	background-color: var(--color-primary-element-light);
	margin-left: auto;
}

.nct__error {
	color: var(--color-error-text);
}

.nct__compose {
	display: flex;
	gap: 8px;
	margin-top: 12px;
}

.nct__compose input {
	flex: 1;
}
</style>
