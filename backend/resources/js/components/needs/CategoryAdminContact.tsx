import { useEffect, useRef, useState } from 'react';
import { Link, router, usePage } from '@inertiajs/react';
import { api, errorMessage } from '@/lib/api';
import {
    Headphones,
    MessageCircle,
    ArrowRight,
    X,
    Send,
    Loader2,
    RotateCcw,
    ChevronDown,
    Clock,
} from 'lucide-react';

/* ------------------------------------------------------------------ */
/*  Types — the user-facing side never sees admin names, roles, or     */
/*  scope.  Every message from a staff member is labelled simply       */
/*  "Customer Service".  The backend strips internal notes and         */
/*  resolves sender identity only on the agent side.                   */
/* ------------------------------------------------------------------ */

interface ChatMessage {
    id: string;
    sender_id: string;
    message: string;
    is_internal: boolean;
    created_at: string;
}

interface ChatTicket {
    id: string;
    ticket_number: string;
    subject: string;
    status: string;
    messages: ChatMessage[];
    created_at: string;
}

interface Props {
    /** Needs category slug — used as the default subject for the chat. */
    slug?: string;
    categoryName?: string;
    /** Compact mode renders as a single "Contact Customer Service" button. */
    compact?: boolean;
}

/**
 * Binance-style unified customer-service live chat.
 *
 * Design principles (matching Binance / best-in-class support systems):
 * 1. The user sees a single "Customer Service" identity — no real names,
 *    no role labels ("Super Admin", "Administrator", etc.) are ever shown.
 * 2. Any available agent can pick up the conversation — it is a ticket
 *    queue, not a 1:1 direct message.
 * 3. Chat history persists: reopening a ticket shows the full previous
 *    conversation so a new agent can review context.
 * 4. The user can reopen a closed ticket at any time.
 * 5. The UI is a floating chat widget that feels like a live chat, not a
 *    form-based ticket system.
 *
 * Backend: leverages the existing TicketController / MessagingService
 * (create, reply, reopen, close) — no new endpoints needed.
 */
export default function CategoryAdminContact({
    slug,
    categoryName,
    compact = false,
}: Props) {
    const shared = usePage().props as {
        auth?: { id?: string; user?: { id?: string; name?: string } } | null;
    };
    const signedIn = Boolean(shared.auth?.id ?? shared.auth?.user?.id);
    const currentUserId = shared.auth?.id ?? shared.auth?.user?.id ?? '';

    const [open, setOpen] = useState(false);
    const [tickets, setTickets] = useState<ChatTicket[]>([]);
    const [activeTicket, setActiveTicket] = useState<ChatTicket | null>(null);
    const [loadingList, setLoadingList] = useState(false);
    const [loadingChat, setLoadingChat] = useState(false);
    const [sending, setSending] = useState(false);
    const [reply, setReply] = useState('');
    const [error, setError] = useState('');

    // New conversation form
    const [showNewForm, setShowNewForm] = useState(false);
    const [newSubject, setNewSubject] = useState('');
    const [newMessage, setNewMessage] = useState('');

    const messagesEndRef = useRef<HTMLDivElement>(null);
    const pollRef = useRef<ReturnType<typeof setInterval> | null>(null);

    /* ---- Load ticket list when the widget opens ---- */
    useEffect(() => {
        if (!open || !signedIn) return;
        loadTickets();
    }, [open, signedIn]);

    /* ---- Poll for new messages when a chat is active ---- */
    useEffect(() => {
        if (open && activeTicket) {
            pollRef.current = setInterval(() => refreshMessages(), 5000);
        }
        return () => {
            if (pollRef.current) {
                clearInterval(pollRef.current);
                pollRef.current = null;
            }
        };
    }, [open, activeTicket?.id]);

    /* ---- Auto-scroll to bottom on new messages ---- */
    useEffect(() => {
        messagesEndRef.current?.scrollIntoView({ behavior: 'smooth' });
    }, [activeTicket?.messages]);

    const loadTickets = async () => {
        setLoadingList(true);
        setError('');
        try {
            const res = await api.get<{ data: ChatTicket[] }>('/api/tickets');
            const list = res.data ?? [];
            setTickets(list);
            // Auto-select the most recent open/in_progress ticket, or the
            // most recent one if none are open.
            const openTicket = list.find(
                (t) => t.status === 'open' || t.status === 'in_progress',
            );
            if (openTicket) {
                await openChat(openTicket.id);
            } else if (list.length > 0) {
                await openChat(list[0].id);
            } else {
                setShowNewForm(true);
            }
        } catch (err) {
            setError(errorMessage(err, 'Could not load conversations.'));
        } finally {
            setLoadingList(false);
        }
    };

    const openChat = async (ticketId: string) => {
        setLoadingChat(true);
        setShowNewForm(false);
        setError('');
        try {
            const res = await api.get<{ data: ChatTicket }>(
                `/api/tickets/${ticketId}`,
            );
            setActiveTicket(res.data);
        } catch (err) {
            setError(errorMessage(err, 'Could not open conversation.'));
        } finally {
            setLoadingChat(false);
        }
    };

    const refreshMessages = async () => {
        if (!activeTicket) return;
        try {
            const res = await api.get<{ data: ChatTicket }>(
                `/api/tickets/${activeTicket.id}`,
            );
            setActiveTicket(res.data);
        } catch {
            // Silent fail — polling errors don't disrupt the user.
        }
    };

    const sendMessage = async () => {
        if (!reply.trim() || !activeTicket) return;
        setSending(true);
        setError('');
        const text = reply.trim();
        setReply('');
        try {
            await api.post(`/api/tickets/${activeTicket.id}/reply`, {
                message: text,
            });
            await refreshMessages();
        } catch (err) {
            setError(errorMessage(err, 'Failed to send message.'));
            setReply(text); // Restore the text so the user doesn't lose it.
        } finally {
            setSending(false);
        }
    };

    const createNewChat = async () => {
        if (!newSubject.trim() || !newMessage.trim()) return;
        setSending(true);
        setError('');
        try {
            const subject = newSubject.trim();
            const message = newMessage.trim();
            const res = await api.post<{ data: { id: string } }>('/api/tickets', {
                subject,
                message,
                priority: 'medium',
            });
            setNewSubject('');
            setNewMessage('');
            setShowNewForm(false);
            await loadTickets();
            await openChat(res.data.id);
        } catch (err) {
            setError(errorMessage(err, 'Could not start conversation.'));
        } finally {
            setSending(false);
        }
    };

    const reopenTicket = async () => {
        if (!activeTicket) return;
        try {
            await api.patch(`/api/tickets/${activeTicket.id}/status`, {
                status: 'open',
            });
            await refreshMessages();
        } catch (err) {
            setError(errorMessage(err, 'Could not reopen conversation.'));
        }
    };

    const closeTicket = async () => {
        if (!activeTicket) return;
        try {
            await api.post(`/api/tickets/${activeTicket.id}/close`);
            await refreshMessages();
        } catch (err) {
            setError(errorMessage(err, 'Could not close conversation.'));
        }
    };

    const handleStartChat = () => {
        if (!signedIn) {
            router.visit('/login');
            return;
        }
        setOpen(true);
    };

    const isClosed =
        activeTicket?.status === 'closed' || activeTicket?.status === 'resolved';

    /* ---------------------------------------------------------------- */
    /*  Render — two modes:                                             */
    /*    1. Closed: a "Contact Customer Service" trigger button        */
    /*    2. Open: a floating chat panel (Binance-style)               */
    /* ---------------------------------------------------------------- */

    if (!open) {
        return (
            <section
                aria-label="Contact customer service"
                className={
                    compact
                        ? 'rounded-lg border border-teal-200 bg-teal-50/60 p-4 dark:border-teal-800 dark:bg-teal-950/20'
                        : 'rounded-xl border border-teal-200 bg-gradient-to-br from-teal-50 to-white p-5 dark:border-teal-800 dark:from-teal-950/30 dark:to-gray-800'
                }
            >
                <div className="flex items-start gap-3">
                    <span className="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-teal-600/10 text-teal-600 dark:text-teal-300">
                        <Headphones className="h-5 w-5" />
                    </span>
                    <div className="min-w-0 flex-1">
                        <h2
                            className={`font-semibold text-gray-900 dark:text-white ${
                                compact ? 'text-sm' : 'text-base'
                            }`}
                        >
                            Need help? Chat with Customer Service
                        </h2>
                        <p className="mt-1 text-xs text-gray-600 dark:text-gray-400">
                            Our support team is here to help. Start a live chat and
                            we'll respond as soon as possible — you can also fill in a
                            Request Your Need form.
                        </p>
                    </div>
                </div>

                <div className="mt-4 flex flex-wrap items-center gap-3">
                    <button
                        type="button"
                        onClick={handleStartChat}
                        className="inline-flex items-center gap-2 rounded-lg bg-teal-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-teal-500"
                    >
                        <MessageCircle className="h-4 w-4" />
                        {signedIn ? 'Start Live Chat' : 'Sign in to Chat'}
                    </button>
                    <Link
                        href={
                            slug
                                ? `/needs/request?category=${encodeURIComponent(slug)}`
                                : '/needs/request'
                        }
                        className="inline-flex items-center gap-1.5 text-sm font-semibold text-teal-600 hover:underline dark:text-teal-300"
                    >
                        Request Your Need <ArrowRight className="h-3.5 w-3.5" />
                    </Link>
                </div>
            </section>
        );
    }

    /* ---- Open: floating chat panel ---- */
    return (
        <>
            {/* Backdrop for mobile */}
            <div
                className="fixed inset-0 z-40 bg-black/30 md:hidden"
                onClick={() => setOpen(false)}
            />

            <div
                className="fixed bottom-0 right-0 z-50 flex h-[85vh] w-full flex-col rounded-t-xl border border-gray-200 bg-white shadow-2xl dark:border-gray-700 dark:bg-gray-900 md:bottom-4 md:right-4 md:h-[600px] md:w-[400px] md:rounded-xl"
                role="dialog"
                aria-label="Customer Service Chat"
            >
                {/* ---- Header ---- */}
                <div className="flex items-center justify-between border-b border-gray-200 bg-teal-600 px-4 py-3 text-white dark:border-gray-700">
                    <div className="flex items-center gap-2">
                        <div className="flex h-8 w-8 items-center justify-center rounded-full bg-white/20">
                            <Headphones className="h-4 w-4" />
                        </div>
                        <div>
                            <p className="text-sm font-semibold">Customer Service</p>
                            <p className="flex items-center gap-1 text-[11px] text-teal-100">
                                <span className="inline-block h-1.5 w-1.5 rounded-full bg-green-300" />
                                Online · We typically reply within minutes
                            </p>
                        </div>
                    </div>
                    <button
                        type="button"
                        onClick={() => setOpen(false)}
                        className="rounded-md p-1.5 text-white/80 transition hover:bg-white/10 hover:text-white"
                        aria-label="Close chat"
                    >
                        <X className="h-5 w-5" />
                    </button>
                </div>

                {/* ---- Body: ticket list / chat thread / new form ---- */}
                <div className="flex flex-1 flex-col overflow-hidden">
                    {/* Ticket selector (shows when multiple tickets exist) */}
                    {tickets.length > 1 && !showNewForm && (
                        <div className="border-b border-gray-100 bg-gray-50 px-3 py-2 dark:border-gray-700 dark:bg-gray-800/60">
                            <details>
                                <summary className="flex cursor-pointer items-center justify-between text-xs font-medium text-gray-600 dark:text-gray-300">
                                    <span className="flex items-center gap-1.5">
                                        <Clock className="h-3.5 w-3.5" />
                                        Previous conversations ({tickets.length})
                                    </span>
                                    <ChevronDown className="h-3.5 w-3.5" />
                                </summary>
                                <ul className="mt-2 space-y-1">
                                    {tickets.map((t) => (
                                        <li key={t.id}>
                                            <button
                                                type="button"
                                                onClick={() => openChat(t.id)}
                                                className={`flex w-full items-center justify-between rounded-md px-2 py-1.5 text-left text-xs transition hover:bg-gray-100 dark:hover:bg-gray-700 ${
                                                    activeTicket?.id === t.id
                                                        ? 'bg-teal-50 text-teal-700 dark:bg-teal-900/30 dark:text-teal-300'
                                                        : 'text-gray-600 dark:text-gray-400'
                                                }`}
                                            >
                                                <span className="truncate">{t.subject}</span>
                                                <span className="ml-2 shrink-0 rounded-full bg-gray-200 px-1.5 py-0.5 text-[10px] dark:bg-gray-600">
                                                    {t.status}
                                                </span>
                                            </button>
                                        </li>
                                    ))}
                                </ul>
                            </details>
                        </div>
                    )}

                    {/* Loading state */}
                    {loadingList || loadingChat ? (
                        <div className="flex flex-1 items-center justify-center">
                            <p className="inline-flex items-center gap-2 text-sm text-gray-500">
                                <Loader2 className="h-4 w-4 animate-spin" />
                                {loadingList ? 'Loading conversations…' : 'Opening chat…'}
                            </p>
                        </div>
                    ) : showNewForm ? (
                        /* ---- New conversation form ---- */
                        <div className="flex flex-1 flex-col gap-3 overflow-y-auto p-4">
                            <p className="text-sm font-medium text-gray-700 dark:text-gray-300">
                                Start a new conversation
                            </p>
                            <input
                                type="text"
                                value={newSubject}
                                onChange={(e) => setNewSubject(e.target.value)}
                                placeholder={
                                    categoryName
                                        ? `About: ${categoryName}`
                                        : 'Subject'
                                }
                                className="block w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-teal-500 focus:outline-none focus:ring-1 focus:ring-teal-500 dark:border-gray-600 dark:bg-gray-800 dark:text-white"
                            />
                            <textarea
                                value={newMessage}
                                onChange={(e) => setNewMessage(e.target.value)}
                                rows={4}
                                placeholder="Describe your question or issue…"
                                className="block w-full flex-1 resize-none rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-teal-500 focus:outline-none focus:ring-1 focus:ring-teal-500 dark:border-gray-600 dark:bg-gray-800 dark:text-white"
                            />
                            {error && (
                                <p className="text-xs text-red-600 dark:text-red-400">{error}</p>
                            )}
                            <div className="flex gap-2">
                                {tickets.length > 0 && (
                                    <button
                                        type="button"
                                        onClick={() => setShowNewForm(false)}
                                        className="flex-1 rounded-lg border border-gray-300 px-3 py-2 text-sm font-medium text-gray-600 hover:bg-gray-50 dark:border-gray-600 dark:text-gray-300"
                                    >
                                        Cancel
                                    </button>
                                )}
                                <button
                                    type="button"
                                    onClick={createNewChat}
                                    disabled={
                                        sending ||
                                        !newSubject.trim() ||
                                        !newMessage.trim()
                                    }
                                    className="flex flex-1 items-center justify-center gap-2 rounded-lg bg-teal-600 px-3 py-2 text-sm font-semibold text-white hover:bg-teal-500 disabled:opacity-50"
                                >
                                    <Send className="h-4 w-4" />
                                    {sending ? 'Starting…' : 'Start Chat'}
                                </button>
                            </div>
                        </div>
                    ) : activeTicket ? (
                        /* ---- Chat thread ---- */
                        <>
                            <div className="flex items-center justify-between border-b border-gray-100 px-3 py-2 dark:border-gray-700">
                                <div className="min-w-0">
                                    <p className="truncate text-sm font-medium text-gray-900 dark:text-white">
                                        {activeTicket.subject}
                                    </p>
                                    <p className="text-[11px] text-gray-400">
                                        #{activeTicket.ticket_number} ·{' '}
                                        {isClosed ? 'Closed' : 'Active'}
                                    </p>
                                </div>
                                <div className="flex items-center gap-1">
                                    {isClosed && (
                                        <button
                                            type="button"
                                            onClick={reopenTicket}
                                            className="inline-flex items-center gap-1 rounded-md px-2 py-1 text-xs font-medium text-teal-600 hover:bg-teal-50 dark:text-teal-300 dark:hover:bg-teal-900/30"
                                        >
                                            <RotateCcw className="h-3 w-3" /> Reopen
                                        </button>
                                    )}
                                    {!isClosed && (
                                        <button
                                            type="button"
                                            onClick={closeTicket}
                                            className="rounded-md px-2 py-1 text-xs font-medium text-gray-500 hover:bg-gray-100 dark:hover:bg-gray-700"
                                        >
                                            Close
                                        </button>
                                    )}
                                    <button
                                        type="button"
                                        onClick={() => setShowNewForm(true)}
                                        className="rounded-md px-2 py-1 text-xs font-medium text-gray-500 hover:bg-gray-100 dark:hover:bg-gray-700"
                                    >
                                        New
                                    </button>
                                </div>
                            </div>

                            {/* Messages */}
                            <div className="flex-1 overflow-y-auto bg-gray-50 px-3 py-4 dark:bg-gray-800/40">
                                <div className="space-y-3">
                                    {activeTicket.messages.length === 0 ? (
                                        <p className="text-center text-sm text-gray-400">
                                            No messages yet. Send a message below to start the conversation.
                                        </p>
                                    ) : (
                                        activeTicket.messages.map((msg) => {
                                            const isOwn = msg.sender_id === currentUserId;
                                            return (
                                                <div
                                                    key={msg.id}
                                                    className={`flex ${
                                                        isOwn ? 'justify-end' : 'justify-start'
                                                    }`}
                                                >
                                                    <div
                                                        className={`max-w-[75%] rounded-2xl px-3 py-2 ${
                                                            isOwn
                                                                ? 'bg-teal-600 text-white'
                                                                : 'bg-white text-gray-800 shadow-sm dark:bg-gray-700 dark:text-gray-200'
                                                        }`}
                                                    >
                                                        {!isOwn && (
                                                            <p className="mb-0.5 text-[11px] font-semibold text-teal-600 dark:text-teal-300">
                                                                Customer Service
                                                            </p>
                                                        )}
                                                        <p className="whitespace-pre-wrap text-sm">
                                                            {msg.message}
                                                        </p>
                                                        <p
                                                            className={`mt-1 text-[10px] ${
                                                                isOwn
                                                                    ? 'text-teal-100'
                                                                    : 'text-gray-400'
                                                            }`}
                                                        >
                                                            {formatTime(msg.created_at)}
                                                        </p>
                                                    </div>
                                                </div>
                                            );
                                        })
                                    )}
                                    <div ref={messagesEndRef} />
                                </div>
                            </div>

                            {/* Composer */}
                            {isClosed ? (
                                <div className="border-t border-gray-200 px-3 py-3 text-center dark:border-gray-700">
                                    <p className="text-xs text-gray-500">
                                        This conversation is closed.
                                    </p>
                                    <button
                                        type="button"
                                        onClick={reopenTicket}
                                        className="mt-2 inline-flex items-center gap-1.5 rounded-lg bg-teal-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-teal-500"
                                    >
                                        <RotateCcw className="h-3.5 w-3.5" /> Reopen Chat
                                    </button>
                                </div>
                            ) : (
                                <div className="border-t border-gray-200 p-3 dark:border-gray-700">
                                    {error && (
                                        <p className="mb-2 text-xs text-red-600 dark:text-red-400">
                                            {error}
                                        </p>
                                    )}
                                    <div className="flex items-end gap-2">
                                        <textarea
                                            value={reply}
                                            onChange={(e) => setReply(e.target.value)}
                                            onKeyDown={(e) => {
                                                if (
                                                    e.key === 'Enter' &&
                                                    !e.shiftKey
                                                ) {
                                                    e.preventDefault();
                                                    sendMessage();
                                                }
                                            }}
                                            rows={1}
                                            placeholder="Type your message…"
                                            className="block max-h-24 min-h-[40px] flex-1 resize-none rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-teal-500 focus:outline-none focus:ring-1 focus:ring-teal-500 dark:border-gray-600 dark:bg-gray-800 dark:text-white"
                                        />
                                        <button
                                            type="button"
                                            onClick={sendMessage}
                                            disabled={sending || !reply.trim()}
                                            className="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-teal-600 text-white transition hover:bg-teal-500 disabled:opacity-50"
                                            aria-label="Send message"
                                        >
                                            {sending ? (
                                                <Loader2 className="h-4 w-4 animate-spin" />
                                            ) : (
                                                <Send className="h-4 w-4" />
                                            )}
                                        </button>
                                    </div>
                                    <p className="mt-1.5 text-center text-[10px] text-gray-400">
                                        Press Enter to send · Shift+Enter for new line
                                    </p>
                                </div>
                            )}
                        </>
                    ) : (
                        <div className="flex flex-1 flex-col items-center justify-center gap-3 p-6">
                            <Headphones className="h-10 w-10 text-gray-300" />
                            <p className="text-center text-sm text-gray-500">
                                No conversations yet. Start a new chat with our support team.
                            </p>
                            <button
                                type="button"
                                onClick={() => setShowNewForm(true)}
                                className="inline-flex items-center gap-2 rounded-lg bg-teal-600 px-4 py-2 text-sm font-semibold text-white hover:bg-teal-500"
                            >
                                <MessageCircle className="h-4 w-4" /> Start New Chat
                            </button>
                        </div>
                    )}
                </div>
            </div>
        </>
    );
}

/* ---- Helpers ---- */

function formatTime(iso: string): string {
    try {
        const d = new Date(iso);
        return d.toLocaleString(undefined, {
            month: 'short',
            day: 'numeric',
            hour: '2-digit',
            minute: '2-digit',
        });
    } catch {
        return '';
    }
}
