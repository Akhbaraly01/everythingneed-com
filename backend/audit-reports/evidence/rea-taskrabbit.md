# REA external capture — TaskRabbit (how-it-works)

- Captured with REA CDP provider (Chrome/153, headless) against `https://www.taskrabbit.com/how-it-works`
- Evidence id: `ev_77cd2f9fd25ef6e3bd30c0b7ba9ed8ee40404f58863e2dd13d598b51498dca21`
- DOM nodes: 854; accessibility text nodes: 346

## Patterns observed (accessibility tree)

- Page title/heading: "How It Works" → "How Taskrabbit Works"
- Hero subheading: "Real help, right in your neighborhood."
- **3-step flow** (explicit numbered steps):
  1. Choose your task and location.
  2. Browse trusted Taskers.
  3. Chat with your Tasker, confirm details, and book.
- **Trust section**: "Booking with confidence"
- **FAQ accordion**: "Questions? We've got answers." with items:
  - How are Taskers vetted & background-checked?
  - How does pricing & payment work?
  - What if I need to cancel or reschedule?
  - How much does Taskrabbit cost?
  - What kind of tasks can I hire a Tasker for?
  - What if I'm not happy with the work?
  - Need more help?
- Footer: social links, Discover/Company columns, app download prompt.

## Gap analysis vs EverythingNeed /needs

| Pattern | EverythingNeed status |
|---|---|
| Numbered 3-step explainer | Missing on /needs and /needs/request → built (`NeedsTrust`) |
| Trust/confidence signals | Partial (verified providers exist; no explicit strip) → built |
| FAQ accordion | Missing → built |
| Location-first ("choose task and location") | Present via LocationPicker + geo DB |
| Browse providers step | `/needs/providers` exists |
| Chat with provider | Messaging module exists |

## Built improvement

`resources/js/components/needs/NeedsTrust.tsx` — inserted into `/needs` (Index) and `/needs/request`.
