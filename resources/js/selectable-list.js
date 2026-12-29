export default () => ({
    selectedTickets: [],

	// Tickets on the current page.
	pageTicketIds: [],

	// Project and release of every ticket seen so far, so a selection can span pages.
	ticketDetails: {},

	setPageTickets(tickets) {
		this.pageTicketIds = tickets.map(ticket => String(ticket.id))

		this.ticketDetails = {
			...this.ticketDetails,
			...Object.fromEntries(tickets.map(ticket => [String(ticket.id), ticket])),
		}
	},

	toggleTicket(id) {
		id = String(id)

		this.selectedTickets = this.selectedTickets.includes(id)
			? this.selectedTickets.filter(ticketId => ticketId !== id)
			: [...this.selectedTickets, id]
	},

	deselectTicket(id) {
		this.selectedTickets = this.selectedTickets.filter(ticketId => ticketId !== String(id))
	},

	isSelected(id) {
		return this.selectedTickets.includes(String(id))
	},

	allSelected() {
		return this.pageTicketIds.length > 0
			&& this.pageTicketIds.every(id => this.selectedTickets.includes(id))
	},

	selectAll() {
		this.selectedTickets = [...this.pageTicketIds]
	},

	toggleAll() {
		this.allSelected() ? this.clearSelection() : this.selectAll()
	},

	// The project shared by every selected ticket, or null when the selection spans projects.
	selectedProjectId() {
		const project_ids = new Set(this.selectedTickets.map(id => this.ticketDetails[id]?.project_id))

		return project_ids.size === 1 ? [...project_ids][0] : null
	},

	anySelectedInRelease() {
		return this.selectedTickets.some(id => this.ticketDetails[id]?.release_id)
	},

	runBulkAction(action, ...params) {
		this.$wire[action]([...this.selectedTickets], ...params)

		this.clearSelection()
	},

	clearSelection() {
		this.selectedTickets = []

		if (this.$wire?.selected_release !== undefined) {
			this.$wire.selected_release = null
		}
	},
});