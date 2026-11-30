<!--
SPDX-FileCopyrightText: 2026 Adam Monsen <haircut@gmail.com>
SPDX-License-Identifier: AGPL-3.0-or-later
-->
<template>
	<div v-if="attachments.length" class="fonzie__attachments">
		<template v-for="(attachment, i) in attachments" :key="i">
			<img
				v-if="attachment.contentType.startsWith('image/')"
				:src="src(attachment)"
				class="fonzie__attachment-image">
			<a
				v-else
				:href="src(attachment)"
				:download="attachment.name || 'attachment'"
				class="fonzie__attachment-file">
				{{ attachment.name || attachment.contentType }}
			</a>
		</template>
	</div>
</template>

<script>
export default {
	name: 'Attachments',

	props: {
		/** [{contentType, name, data (base64)}] */
		attachments: {
			type: Array,
			required: true,
		},
	},

	methods: {
		src(attachment) {
			return `data:${attachment.contentType};base64,${attachment.data}`
		},
	},
}
</script>

<style scoped>
.fonzie__attachments {
	display: flex;
	flex-direction: column;
	gap: 4px;
	margin-bottom: 4px;
}

.fonzie__attachment-image {
	align-self: flex-start;
	max-width: 100%;
	max-height: 300px;
	object-fit: contain;
	border-radius: 4px;
	display: block;
}

.fonzie__attachment-file {
	display: inline-block;
}
</style>
