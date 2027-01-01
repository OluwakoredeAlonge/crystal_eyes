# Crystal Eye Clinic EMR

Nursing station and doctor's consultation for an eye clinic. Laravel 13 + Breeze (Blade) + Tailwind + Alpine.js, MySQL (create an empty `eyeclinic` database and set `DB_USERNAME` and `DB_PASSWORD` in `.env`; SQLite also works).

## Run it

```powershell
composer install
npm install
copy .env.example .env        # skip if .env exists
php artisan key:generate
php artisan migrate:fresh --seed   # demo data, local only
npm run build                 # or: npm run dev
php artisan serve
```

Open http://127.0.0.1:8000 and sign in.

### Demo accounts (local only, password `password`)

| Role | Email |
| --- | --- |
| Nurse | amaka@crystaleye.test, david@crystaleye.test |
| Doctor (ngozi is the clinic **owner**) | ngozi@crystaleye.test, samuel@crystaleye.test |
| Front desk | grace@crystaleye.test |
| Clinic manager (non-clinical, full inventory access) | admin@crystaleye.test |

The demo seeder refuses to run in production. **Never seed these accounts on a real server.**

### Owner, staff and passwords

- **First run:** open the app. With no users yet, every address leads to **Set up your clinic**, where the owner (a doctor) registers. Once that account exists, `/register` only redirects to the login page. There is exactly one owner: the database enforces it.
- **The owner** can do everything in inventory, sales and purchasing without ticking anything, and alone has the **Administration** menu: **Staff & access** (add people, edit role and title, tick their inventory permissions, switch accounts off or on) and **Permissions by person**. The dashboard has shortcuts to add a product or staff member.
- **New staff and password resets** get a generated one-time password, shown once to the owner. The person is forced to choose their own password at first sign-in; a reset also signs them out everywhere. Accounts are switched off rather than deleted so that the records they made keep their author.
- **Recovery and scripting:** `php artisan emr:user` creates an account from the command line, and `php artisan emr:make-owner someone@example.com` makes an existing doctor the owner of a clinic that has none (for example after upgrading).

## How it works

- **Pages** are Blade views in `resources/views/pages`, inside the layout `resources/views/layouts/app.blade.php`. Shared pieces are components in `resources/views/components/emr`.
- **Behaviour** is Alpine, in `resources/js/pages/*.js`. It talks to a same-origin JSON API (`routes/web.php`, `app/Http/Controllers/Api`) using the session cookie and CSRF token. `resources/js/api.js` is the fetch wrapper.
- **Visit flow:** scheduled → waiting (check-in, today only) → triage → ready (nurse finishes triage) → in-consult (doctor calls in) → completed (signed). A visit can also be marked no-show from scheduled.

## Access rules

- Only nurses and doctors can see clinical data. Front desk gets demographics, bookings and queue status; the API leaves triage and consultation out of their responses.
- Only nurses write triage. Only doctors write consultations.
- A signed consultation is read-only: later saves return 409. Signing needs at least one diagnosis and a follow-up interval.
- Important actions are written to the `activity_logs` table.

## Inventory, sales and purchasing

A separate section of the app (sidebar → Inventory) for the clinic's stock, sales and suppliers. It is modelled on UbiquePOS (`stock_histories`, stock snapshots, vendors and deliveries, per-user permissions), simplified for a clinic with one location.

| Screen | What it is for |
| --- | --- |
| Overview | Stock value, low / out / expiring items, today's sales, orders awaiting delivery, amount owed to vendors. Each block only shows if you may see it. |
| Items & stock | The item list with stock levels. Add/edit items, adjust stock (add and remove are separate permissions), write off broken/expired/used stock. |
| **Daily stock count** | For each item and day: opening + received − sold + returned − written off ± adjusted = closing. Today can be physically counted; finalising applies each difference to stock and locks the day. |
| **Stock movements** | The ledger. Every change to stock with who, when, why, the document it came from, and the balance after. |
| **Sales history** | Every sale with filters, totals by payment method, refunds and (with cost permission) profit. Open a sale for its lines, payments, returns and receipt. CSV export. |
| New sale | Point of sale: search items, attach a patient or walk-in name, split payments, change, optional discount. Opens a printable receipt. |
| **Purchase orders** | Orders placed with vendors: draft → sent → part received → received (or cancelled). Deliveries can be booked against an order or with none. |
| Vendors | Supplier details, payment terms, credit limit, and each vendor's account: deliveries, payments, running balance, what is overdue. |
| Dispensing | Signed prescriptions from the consulting room waiting to be given out (see below). |
| Staff permissions | Administrator only. Tick what each person may do. |

### Permissions

Nobody has any inventory access until the administrator grants it (Staff permissions). The keys are in `User::PERMISSIONS`: `view_inventory`, `manage_items`, `see_costs`, `stock_adjustments`, `stock_reductions`, `write_off_stock`, `count_stock`, `view_stock_movements`, `manage_vendors`, `record_vendor_payments`, `manage_orders`, `receive_stock`, `make_sales`, `view_sales_history`, `view_all_sales`, `give_discounts`, `reprint_receipts`, `process_returns`, `dispense_prescriptions`. The `admin` role always has all of them and is not a clinical role (no patient records). Checks are enforced by the `permission:` route middleware and again in the services, not just by hiding buttons. Changes to permissions are written to the activity log.

### How it is built to stay correct

- **One ledger.** Stock only changes through `App\Services\StockLedger::move()`, which locks the item, refuses a negative balance and records the movement with `balance_after`. Stock on hand always equals the sum of its movements. The tests assert this after every flow.
- **Prices and totals come from the database**, never from the browser. Discounts need `give_discounts`. Payments must cover the total; change comes off the cash line.
- **Returns** can put goods back in stock or not, and refund the discounted share of the price, never more than was paid.
- **Receipts:** the seller can print their own sale for 15 minutes. After that, opening it is a *reprint*: needs `reprint_receipts`, is counted on the sale and is logged.
- **Vendor balance is derived** (deliveries − payments), never stored; payments settle the oldest delivery first. Deliveries are checked against the vendor's credit limit. Receiving sets the item's cost price to the latest price paid.
- **Batches and expiry.** Each delivery (or opening stock) is kept as its own batch with a batch number and expiry date; medicines must have one. Anything sold or removed comes from the batch that expires first, and **expired batches are never sold** (they show on Items & stock and the Overview for write-off). A customer return goes back into the batch it was sold from. The item's stock is always the total of its batches, and the tests check it.

### Link to the consulting room

Drugs on a **signed** consultation appear in Dispensing with the patient's allergies and matching stock items (matched on the drug's first word). Dispensing sells them through the normal sale flow with `visit_id` and `medication_order_id`, so stock goes down, the receipt names the patient, and the prescription line is marked dispensed once (it cannot be dispensed twice or against another visit). Only the drug lines are exposed, never clinical notes. While prescribing, the doctor also sees a status beside each drug (in clinic stock, low, out of stock, or not stocked). It comes from `POST /api/stock-hints`, returns only a status word (no quantities or prices), and treats expired stock as unavailable.

## Things to know before going live

- `APP_TIMEZONE` is `Africa/Lagos` in `.env.example`; it decides what "today" means for the daily stock count and sales. Check it for your site. Currency is `₦`, set in `config/inventory.php`.
- The consultation autosaves (debounced). There is no optimistic locking, so two people editing the same consultation at once means the last save wins.
- Tests: `php artisan test` (includes role, validation, signed-record and demo-data checks).
