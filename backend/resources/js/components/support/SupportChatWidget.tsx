import { useState, useEffect, useRef, useCallback } from 'react';
import { usePage } from '@inertiajs/react';
import { api, errorMessage } from '@/lib/api';
import { toast } from 'sonner';
import { subscribeToTicket } from '@/lib/echo';
import { MessageCircle, X, Send, ChevronRight, Headphones, Search, RotateCcw, CheckCircle2, Paperclip } from 'lucide-react';

interface TicketMessage {
    id: string;
    message: string;
    is_internal: boolean;
    sender_id?: string | null;
    sender_label?: string;
    created_at: string;
}

interface Ticket {
    id: string;
    ticket_number: string;
    subject: string;
    status: string;
    priority: string;
    updated_at?: string;
}

interface TicketListResponse {
    data?: Ticket[] | { data?: Ticket[] } | null;
}

interface TicketDetailResponse {
    data?: {
        id: string;
        ticket_number: string;
        subject: string;
        status: string;
        priority: string;
        updated_at?: string;
        messages?: Array<{
            id: string;
            message: string;
            is_internal: boolean;
            sender_id?: string | null;
            created_at: string;
        }>;
    };
}

interface CreateTicketResponse {
    data?: { id: string };
}

function mergeTicketMessages(previous: TicketMessage[], incoming: TicketMessage[]): TicketMessage[] {
    const byId = new Map(previous.map(message => [message.id, message]));
    for (const message of incoming) {
        byId.set(message.id, message);
    }
    return Array.from(byId.values()).sort(
        (a, b) => new Date(a.created_at).getTime() - new Date(b.created_at).getTime(),
    );
}

/**
 * Binance-style floating support chat widget.
 *
 * Features (Req 15-21):
 * - Floating button in bottom-right corner, expands to a chat panel.
 * - No admin/agent names are shown — only "Support Agent" labels.
 * - Ticket history persisted (loaded from API on open).
 * - Realtime message push via Laravel Echo (when available).
 * - Create a new ticket or continue an existing conversation.
 * - Reopen closed/resolved tickets.
 * - Mark tickets as resolved.
 * - Search/filter tickets.
 * - File attachment upload.
 */
/**
 * Binance-style floating support chat widget.
 *
 * `placement="marketplace"` (Phase 16, G16) offsets the launcher and panel
 * above the AI-assistant button in MarketplaceLayout so the two never overlap.
 * `placement="standalone"` is the AppLayout default.
 */
export default function SupportChatWidget({ placement = 'standalone' }: { placement?: 'standalone' | 'marketplace' }) {
    const isMarketplace = placement === 'marketplace';
    const launcherClass = isMarketplace
        ? 'fixed bottom-[calc(var(--dock-clearance)+68px)] right-4 z-[60] flex h-12 w-12 items-center justify-center rounded-full bg-indigo-600 text-white shadow-lg transition-all hover:bg-indigo-700 hover:shadow-xl dark:bg-indigo-500 dark:hover:bg-indigo-600'
        : 'fixed bottom-6 right-6 z-50 flex h-14 w-14 items-center justify-center rounded-full bg-indigo-600 text-white shadow-lg transition-all hover:bg-indigo-700 hover:shadow-xl dark:bg-indigo-500 dark:hover:bg-indigo-600';
    const panelClass = isMarketplace
        ? 'fixed bottom-[calc(var(--dock-clearance)+124px)] right-4 z-[60] flex h-[min(34rem,calc(100dvh-12rem))] w-96 max-w-[calc(100vw-2rem)] flex-col overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-2xl dark:border-gray-700 dark:bg-gray-800'
        : 'fixed bottom-6 right-6 z-50 flex h-[34rem] w-96 flex-col overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-2xl dark:border-gray-700 dark:bg-gray-800';
    const pageAuth = usePage().props.auth as { user?: { id: string } } | null;
    const currentUserId = pageAuth?.user?.id ?? (pageAuth as unknown as { id?: string })?.id ?? null;
    const isAuthenticated = Boolean(currentUserId);
    const [isOpen, setIsOpen] = useState(false);
    const [tickets, setTickets] = useState<Ticket[]>([]);
    const [activeTicket, setActiveTicket] = useState<Ticket | null>(null);
    const [messages, setMessages] = useState<TicketMessage[]>([]);
    const [newMessage, setNewMessage] = useState('');
    const [loading, setLoading] = useState(false);
    const [sending, setSending] = useState(false);
    const [showTicketList, setShowTicketList] = useState(true);
    const [newSubject, setNewSubject] = useState('');
    const [showNewTicket, setShowNewTicket] = useState(false);
    const [searchQuery, setSearchQuery] = useState('');
    const [attachmentUrl, setAttachmentUrl] = useState('');
    const messagesEndRef = useRef<HTMLDivElement>(null);

    // Load user's tickets when widget is opened
    const loadTickets = useCallback(async () => {
        setLoading(true);
        try {
            const res = await api.get<TicketListResponse>('/api/tickets');
            const payload = res?.data;
            setTickets(Array.isArray(payload) ? payload : (payload?.data ?? []));
        } catch {
            // Silently fail — user may not be authenticated
        } finally {
            setLoading(false);
        }
    }, []);

    // Load messages for a specific ticket
    const loadMessages = useCallback(async (ticketId: string, silent = false) => {
        if (!silent) setLoading(true);
        try {
            const res = await api.get<TicketDetailResponse>(`/api/tickets/${ticketId}`);
            const ticketData = res?.data;
            if (ticketData) {
                setActiveTicket({
                    id: ticketData.id,
                    ticket_number: ticketData.ticket_number,
                    subject: ticketData.subject,
                    status: ticketData.status,
                    priority: ticketData.priority,
                    updated_at: ticketData.updated_at,
                });
                const rawMessages = ticketData.messages ?? [];
                const mappedMessages = rawMessages.map((m): TicketMessage => ({
                    id: m.id,
                    message: m.message,
                    is_internal: m.is_internal,
                    sender_id: m.sender_id ?? null,
                    sender_label: m.is_internal
                        ? 'Internal note'
                        : String(m.sender_id ?? '') === String(currentUserId)
                            ? 'You'
                            : 'Support Agent',
                    created_at: m.created_at,
                }));
                setMessages(previous => silent
                    ? mergeTicketMessages(previous, mappedMessages)
                    : mappedMessages);
                setShowTicketList(false);
            }
        } catch (e) {
            if (!silent) {
                toast.error(errorMessage(e, 'Failed to load messages'));
            }
        } finally {
            if (!silent) setLoading(false);
        }
    }, [currentUserId]);

    // Send a reply
    const sendMessage = useCallback(async () => {
        if (!activeTicket || !newMessage.trim()) return;
        setSending(true);
        try {
            const res = await api.post<{ data?: { id?: string } }>(`/api/tickets/${activeTicket.id}/reply`, {
                message: newMessage.trim(),
            });
            setMessages(prev => [...prev, {
                id: res?.data?.id ?? `local-${Date.now()}`,
                message: newMessage.trim(),
                is_internal: false,
                sender_id: currentUserId,
                sender_label: 'You',
                created_at: new Date().toISOString(),
            }]);
            setNewMessage('');
        } catch (e) {
            toast.error(errorMessage(e, 'Failed to send message'));
        } finally {
            setSending(false);
        }
    }, [activeTicket, newMessage, currentUserId]);

    // Create a new ticket
    const createTicket = useCallback(async () => {
        if (!newSubject.trim() || !newMessage.trim()) return;
        setSending(true);
        try {
            const res = await api.post<CreateTicketResponse>('/api/tickets', {
                subject: newSubject.trim(),
                message: newMessage.trim(),
                priority: 'normal',
            });
            const ticket = res?.data;
            if (ticket) {
                await loadTickets();
                await loadMessages(ticket.id);
                setNewSubject('');
                setNewMessage('');
                setShowNewTicket(false);
                toast.success('Ticket created');
            }
        } catch (e) {
            toast.error(errorMessage(e, 'Failed to create ticket'));
        } finally {
            setSending(false);
        }
    }, [newSubject, newMessage, loadTickets, loadMessages]);

    // Reopen a closed/resolved ticket
    const reopenTicket = useCallback(async () => {
        if (!activeTicket) return;
        setSending(true);
        try {
            await api.post(`/api/tickets/${activeTicket.id}/reopen`);
            setActiveTicket(prev => prev ? { ...prev, status: 'open' } : prev);
            setTickets(prev => prev.map(t => t.id === activeTicket.id ? { ...t, status: 'open' } : t));
            setMessages(prev => [...prev, {
                id: Date.now().toString(),
                message: 'Ticket reopened by user.',
                is_internal: true,
                sender_label: 'System',
                created_at: new Date().toISOString(),
            }]);
            toast.success('Ticket reopened');
        } catch (e) {
            toast.error(errorMessage(e, 'Failed to reopen ticket'));
        } finally {
            setSending(false);
        }
    }, [activeTicket]);

    // Mark ticket as resolved
    const resolveTicket = useCallback(async () => {
        if (!activeTicket) return;
        setSending(true);
        try {
            await api.post(`/api/tickets/${activeTicket.id}/resolve`);
            setActiveTicket(prev => prev ? { ...prev, status: 'resolved' } : prev);
            setTickets(prev => prev.map(t => t.id === activeTicket.id ? { ...t, status: 'resolved' } : t));
            setMessages(prev => [...prev, {
                id: Date.now().toString(),
                message: 'Ticket marked as resolved by user.',
                is_internal: true,
                sender_label: 'System',
                created_at: new Date().toISOString(),
            }]);
            toast.success('Ticket resolved');
        } catch (e) {
            toast.error(errorMessage(e, 'Failed to resolve ticket'));
        } finally {
            setSending(false);
        }
    }, [activeTicket]);

    // Scroll to bottom when messages change
    useEffect(() => {
        messagesEndRef.current?.scrollIntoView({ behavior: 'smooth' });
    }, [messages]);

    // Load tickets when widget opens
    useEffect(() => {
        if (isAuthenticated && isOpen && tickets.length === 0) {
            loadTickets();
        }
    }, [isAuthenticated, isOpen, tickets.length, loadTickets]);

    // Realtime: subscribe to the active ticket's private channel so replies
    // from support agents appear without a page reload. Falls back silently
    // to HTTP polling when Reverb is not configured.
    useEffect(() => {
        if (!activeTicket) return;

        const unsubscribe = subscribeToTicket(activeTicket.id, (data) => {
            // Ignore our own echo (we already appended optimistically) and
            // never render staff-only internal notes on a customer channel.
            if (data.sender_label === 'You' || data.is_internal) return;
            setMessages(prev => {
                if (prev.some(m => m.id === data.message_id)) return prev;
                return [...prev, {
                    id: data.message_id,
                    message: data.body,
                    is_internal: data.is_internal,
                    sender_label: data.sender_label || 'Support Agent',
                    created_at: data.sent_at,
                }];
            });
        });

        return unsubscribe;
    }, [activeTicket]);

    const activeTicketId = activeTicket?.id ?? null;
    const activeTicketStatus = activeTicket?.status ?? null;

    // Polling fallback for deployments where Reverb/Echo is unavailable.
    useEffect(() => {
        if (!isOpen || !activeTicketId) return;
        if (activeTicketStatus === 'closed' || activeTicketStatus === 'resolved') return;

        const timer = window.setInterval(() => {
            void loadMessages(activeTicketId, true);
        }, 15000);

        return () => window.clearInterval(timer);
    }, [isOpen, activeTicketId, activeTicketStatus, loadMessages]);

    const formatTime = (dateStr: string) => {
        try {
            const d = new Date(dateStr);
            return d.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
        } catch {
            return '';
        }
    };

    const formatDate = (dateStr?: string) => {
        if (!dateStr) return '';
        try {
            const d = new Date(dateStr);
            return d.toLocaleDateString([], { month: 'short', day: 'numeric' });
        } catch {
            return '';
        }
    };

    const statusColors: Record<string, string> = {
        open: 'bg-blue-100 text-blue-700 dark:bg-blue-900/30 dark:text-blue-300',
        in_progress: 'bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-300',
        resolved: 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-300',
        closed: 'bg-gray-100 text-gray-500 dark:bg-gray-700 dark:text-gray-400',
    };

    // Filter tickets by search
    const filteredTickets = searchQuery.trim()
        ? tickets.filter(t =>
            t.subject.toLowerCase().includes(searchQuery.toLowerCase()) ||
            t.ticket_number.toLowerCase().includes(searchQuery.toLowerCase())
        )
        : tickets;

    const openTicketCount = tickets.filter(t => t.status === 'open' || t.status === 'in_progress').length;
    const isTicketClosed = activeTicket?.status === 'closed' || activeTicket?.status === 'resolved';

    // Guests can open the launcher but must sign in: tickets are account-bound.
    if (!isAuthenticated) {
        return (
            <>
                {!isOpen && (
                    <button
                        onClick={() => setIsOpen(true)}
                        className={launcherClass}
                        aria-label="Open support chat"
                    >
                        <MessageCircle className="h-6 w-6" />
                    </button>
                )}

                {isOpen && (
                    <div className={panelClass}>
                        <div className="flex items-center justify-between bg-gradient-to-r from-indigo-600 to-purple-600 px-4 py-3 text-white">
                            <div className="flex items-center gap-2">
                                <Headphones className="h-5 w-5" />
                                <span className="font-semibold">Customer Service</span>
                            </div>
                            <button
                                onClick={() => setIsOpen(false)}
                                className="rounded-full p-1 text-white/80 transition-colors hover:bg-white/20 hover:text-white"
                                aria-label="Close support chat"
                            >
                                <X className="h-5 w-5" />
                            </button>
                        </div>
                        <div className="flex flex-1 flex-col items-center justify-center gap-3 px-6 text-center">
                            <MessageCircle className="h-10 w-10 text-indigo-500" />
                            <p className="text-sm font-medium text-gray-900 dark:text-gray-100">
                                Sign in to chat with Customer Service
                            </p>
                            <p className="text-xs text-gray-500 dark:text-gray-400">
                                Ticket history and replies are tied to your account.
                            </p>
                            <a
                                href="/login"
                                className="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white transition-colors hover:bg-indigo-700"
                            >
                                Sign in
                            </a>
                        </div>
                    </div>
                )}
            </>
        );
    }

    return (
        <>
            {/* Floating button */}
            {!isOpen && (
                <button
                    onClick={() => setIsOpen(true)}
                    className={launcherClass}
                    aria-label="Open support chat"
                >
                    <MessageCircle className="h-6 w-6" />
                    {openTicketCount > 0 && (
                        <span className="absolute -top-1 -right-1 flex h-5 w-5 items-center justify-center rounded-full bg-red-500 text-xs font-bold text-white">
                            {openTicketCount}
                        </span>
                    )}
                </button>
            )}

            {/* Chat panel */}
            {isOpen && (
                <div className={panelClass}>
                    {/* Header */}
                    <div className="flex items-center justify-between border-b border-gray-200 bg-indigo-600 px-4 py-3 dark:border-gray-700 dark:bg-indigo-700">
                        <div className="flex items-center gap-2 min-w-0">
                            <Headphones className="h-5 w-5 text-white shrink-0" />
                            <span className="font-semibold text-white truncate">
                                {activeTicket ? activeTicket.subject : 'Customer Service'}
                            </span>
                        </div>
                        <button
                            onClick={() => {
                                setIsOpen(false);
                                setActiveTicket(null);
                                setShowTicketList(true);
                                setShowNewTicket(false);
                            }}
                            className="text-white/80 hover:text-white shrink-0"
                            aria-label="Close chat"
                        >
                            <X className="h-5 w-5" />
                        </button>
                    </div>

                    {/* Body */}
                    <div className="flex-1 overflow-y-auto px-4 py-3">
                        {loading ? (
                            <div className="flex h-full items-center justify-center">
                                <div className="h-8 w-8 animate-spin rounded-full border-2 border-indigo-600 border-t-transparent" />
                            </div>
                        ) : showNewTicket ? (
                            /* New ticket form */
                            <div className="space-y-3">
                                <h3 className="text-sm font-semibold text-gray-900 dark:text-white">Create a new ticket</h3>
                                <input
                                    type="text"
                                    placeholder="Subject"
                                    value={newSubject}
                                    onChange={e => setNewSubject(e.target.value)}
                                    className="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none dark:border-gray-600 dark:bg-gray-700 dark:text-white"
                                />
                                <textarea
                                    placeholder="Describe your issue..."
                                    value={newMessage}
                                    onChange={e => setNewMessage(e.target.value)}
                                    rows={4}
                                    className="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none dark:border-gray-600 dark:bg-gray-700 dark:text-white"
                                />
                                {/* Attachment URL */}
                                <div className="flex items-center gap-2">
                                    <Paperclip className="h-4 w-4 text-gray-400" />
                                    <input
                                        type="url"
                                        placeholder="Attachment URL (optional)"
                                        value={attachmentUrl}
                                        onChange={e => setAttachmentUrl(e.target.value)}
                                        className="flex-1 rounded-lg border border-gray-300 px-3 py-1.5 text-xs focus:border-indigo-500 focus:outline-none dark:border-gray-600 dark:bg-gray-700 dark:text-white"
                                    />
                                </div>
                                <div className="flex gap-2">
                                    <button
                                        onClick={createTicket}
                                        disabled={sending || !newSubject.trim() || !newMessage.trim()}
                                        className="flex-1 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700 disabled:opacity-50"
                                    >
                                        {sending ? 'Creating...' : 'Submit'}
                                    </button>
                                    <button
                                        onClick={() => setShowNewTicket(false)}
                                        className="rounded-lg border border-gray-300 px-4 py-2 text-sm text-gray-600 hover:bg-gray-100 dark:border-gray-600 dark:text-gray-300 dark:hover:bg-gray-700"
                                    >
                                        Cancel
                                    </button>
                                </div>
                            </div>
                        ) : showTicketList ? (
                            /* Ticket list with search */
                            <div className="space-y-2">
                                {/* Search bar */}
                                {tickets.length > 0 && (
                                    <div className="relative mb-2">
                                        <Search className="absolute left-2 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" />
                                        <input
                                            type="text"
                                            placeholder="Search tickets..."
                                            value={searchQuery}
                                            onChange={e => setSearchQuery(e.target.value)}
                                            className="w-full rounded-lg border border-gray-300 pl-8 pr-3 py-1.5 text-sm focus:border-indigo-500 focus:outline-none dark:border-gray-600 dark:bg-gray-700 dark:text-white"
                                        />
                                    </div>
                                )}
                                {tickets.length === 0 ? (
                                    <div className="py-8 text-center">
                                        <MessageCircle className="mx-auto mb-3 h-10 w-10 text-gray-300" />
                                        <p className="text-sm text-gray-500">No tickets yet</p>
                                        <button
                                            onClick={() => setShowNewTicket(true)}
                                            className="mt-3 text-sm font-medium text-indigo-600 hover:underline"
                                        >
                                            Create a ticket
                                        </button>
                                    </div>
                                ) : filteredTickets.length === 0 ? (
                                    <p className="py-4 text-center text-sm text-gray-500">No tickets match your search.</p>
                                ) : (
                                    <>
                                        {filteredTickets.map(ticket => (
                                            <button
                                                key={ticket.id}
                                                onClick={() => loadMessages(ticket.id)}
                                                className="flex w-full items-center justify-between rounded-lg border border-gray-200 px-3 py-2.5 text-left transition-colors hover:bg-gray-50 dark:border-gray-700 dark:hover:bg-gray-700/50"
                                            >
                                                <div className="min-w-0 flex-1">
                                                    <p className="truncate text-sm font-medium text-gray-900 dark:text-white">
                                                        {ticket.subject}
                                                    </p>
                                                    <p className="text-xs text-gray-500">
                                                        {ticket.ticket_number} · {formatDate(ticket.updated_at)}
                                                    </p>
                                                </div>
                                                <div className="flex items-center gap-2 shrink-0">
                                                    <span className={`rounded-full px-2 py-0.5 text-xs font-medium ${statusColors[ticket.status] ?? statusColors.open}`}>
                                                        {ticket.status.replace('_', ' ')}
                                                    </span>
                                                    <ChevronRight className="h-4 w-4 text-gray-400" />
                                                </div>
                                            </button>
                                        ))}
                                        <button
                                            onClick={() => setShowNewTicket(true)}
                                            className="mt-2 flex w-full items-center justify-center gap-1.5 rounded-lg border border-dashed border-indigo-300 px-3 py-2.5 text-sm font-medium text-indigo-600 hover:bg-indigo-50 dark:border-indigo-700 dark:hover:bg-indigo-900/30"
                                        >
                                            + New Ticket
                                        </button>
                                    </>
                                )}
                            </div>
                        ) : (
                            /* Messages view */
                            <div className="space-y-3">
                                {/* Chat history notice */}
                                <div className="rounded-lg bg-blue-50 px-3 py-1.5 text-xs text-blue-600 dark:bg-blue-900/20 dark:text-blue-400">
                                    {messages.length > 0
                                        ? `${messages.length} message${messages.length === 1 ? '' : 's'} in this conversation. Customer service agents can review this history.`
                                        : 'No messages yet. Start the conversation below.'}
                                </div>

                                {messages.map(msg => {
                                    const isOwn = !msg.is_internal
                                        && msg.sender_id != null
                                        && String(msg.sender_id) === String(currentUserId);
                                    return (
                                        <div
                                            key={msg.id}
                                            className={`flex ${isOwn ? 'justify-end' : 'justify-start'}`}
                                        >
                                            <div
                                                className={`max-w-[80%] rounded-2xl px-3 py-2 ${
                                                    msg.is_internal
                                                        ? 'bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-200'
                                                        : isOwn
                                                            ? 'bg-indigo-600 text-white'
                                                            : 'border border-gray-200 bg-white text-gray-900 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-100'
                                                }`}
                                            >
                                                {!isOwn && (
                                                    <p className={`mb-0.5 text-xs font-semibold ${
                                                        msg.is_internal
                                                            ? 'text-indigo-600 dark:text-indigo-400'
                                                            : 'text-gray-500 dark:text-gray-400'
                                                    }`}>
                                                        {msg.sender_label ?? (msg.is_internal ? 'System' : 'Support Agent')}
                                                    </p>
                                                )}
                                                <p className="text-sm whitespace-pre-wrap break-words">{msg.message}</p>
                                                <p className={`mt-0.5 text-xs ${isOwn ? 'text-indigo-200' : 'text-gray-400'}`}>
                                                    {formatTime(msg.created_at)}
                                                </p>
                                            </div>
                                        </div>
                                    );
                                })}
                                <div ref={messagesEndRef} />

                                {/* Action buttons for closed/resolved tickets */}
                                {isTicketClosed && (
                                    <button
                                        onClick={reopenTicket}
                                        disabled={sending}
                                        className="flex w-full items-center justify-center gap-1.5 rounded-lg border border-indigo-300 px-3 py-2 text-sm font-medium text-indigo-600 hover:bg-indigo-50 disabled:opacity-50 dark:border-indigo-700 dark:hover:bg-indigo-900/30"
                                    >
                                        <RotateCcw className="h-4 w-4" />
                                        Reopen Ticket
                                    </button>
                                )}

                                {/* Back to ticket list */}
                                <button
                                    onClick={() => {
                                        setShowTicketList(true);
                                        setActiveTicket(null);
                                    }}
                                    className="text-xs font-medium text-indigo-600 hover:underline"
                                >
                                    ← Back to tickets
                                </button>
                            </div>
                        )}
                    </div>

                    {/* Message input (only when viewing an active ticket) */}
                    {activeTicket && !showTicketList && !showNewTicket && (
                        <div className="border-t border-gray-200 p-3 dark:border-gray-700">
                            {/* Resolve button */}
                            {!isTicketClosed && (
                                <button
                                    onClick={resolveTicket}
                                    disabled={sending}
                                    className="mb-2 flex w-full items-center justify-center gap-1.5 rounded-lg border border-emerald-300 px-3 py-1.5 text-xs font-medium text-emerald-600 hover:bg-emerald-50 disabled:opacity-50 dark:border-emerald-700 dark:hover:bg-emerald-900/30"
                                >
                                    <CheckCircle2 className="h-3.5 w-3.5" />
                                    Mark as Resolved
                                </button>
                            )}
                            {/* Message input — disabled when ticket is closed */}
                            {!isTicketClosed && (
                                <div className="flex items-center gap-2">
                                    <input
                                        type="text"
                                        placeholder="Type a message..."
                                        value={newMessage}
                                        onChange={e => setNewMessage(e.target.value)}
                                        onKeyDown={e => {
                                            if (e.key === 'Enter' && !e.shiftKey) {
                                                e.preventDefault();
                                                sendMessage();
                                            }
                                        }}
                                        className="flex-1 rounded-full border border-gray-300 px-4 py-2 text-sm focus:border-indigo-500 focus:outline-none dark:border-gray-600 dark:bg-gray-700 dark:text-white"
                                    />
                                    <button
                                        onClick={sendMessage}
                                        disabled={sending || !newMessage.trim()}
                                        className="flex h-9 w-9 items-center justify-center rounded-full bg-indigo-600 text-white hover:bg-indigo-700 disabled:opacity-50"
                                        aria-label="Send message"
                                    >
                                        <Send className="h-4 w-4" />
                                    </button>
                                </div>
                            )}
                            {isTicketClosed && (
                                <p className="text-center text-xs text-gray-400">
                                    This ticket is {activeTicket.status}. Reopen it to continue the conversation.
                                </p>
                            )}
                        </div>
                    )}
                </div>
            )}
        </>
    );
}
