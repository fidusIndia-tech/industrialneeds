<?php

namespace App\CPU;

use Illuminate\Support\Facades\DB;

/**
 * Unified view over every inbound lead the site captures.
 *
 * Leads arrive through four independent flows, each with its own table, its own admin
 * screen and its own alert email:
 *
 *   inquiry  -> inquiries    (retired product enquiry form; historical rows only)
 *   quote    -> quotes       (RFQ "Request a Quote / Inquire" modal, App\Mail\QuoteRequested)
 *   chat     -> chat_leads   (on-site scripted chatbot, App\Mail\ChatLeadAlert)
 *   contact  -> contacts     (contact / "Quick Quote" form, App\Mail\ContactMessage)
 *
 * Because the tables are unrelated the admin previously had to check four screens to see
 * what had come in. This class normalises all four into one shape and UNION ALLs them so
 * a single date-sorted, paginated inbox can be rendered. Rows stay read-only here — each
 * one links back to its own source screen for the actions specific to it.
 */
class LeadManager
{
    /** Source key => human label. Order also drives the filter dropdown. */
    const SOURCES = [
        'inquiry' => 'Product Inquiry',
        'quote'   => 'Quote Request',
        'chat'    => 'Chat Lead',
        'contact' => 'Contact Message',
    ];

    /**
     * The four normalised sub-queries, keyed by source.
     *
     * Every select must expose the same columns in the same order for the UNION to be legal:
     * source, id, name, phone, email, subject, product_id, message, status, created_at.
     */
    private static function source_queries(?string $search = null): array
    {
        $queries = [];

        $queries['inquiry'] = DB::table('inquiries')->select([
            DB::raw("'inquiry' as source"),
            'id',
            DB::raw('customer_name as name'),
            DB::raw('phone_number as phone'),
            'email',
            DB::raw('NULL as subject'),
            'product_id',
            'message',
            'status',
            'created_at',
        ]);

        $queries['quote'] = DB::table('quotes')->select([
            DB::raw("'quote' as source"),
            'id',
            DB::raw('customer_name as name'),
            DB::raw('phone_number as phone'),
            'email',
            DB::raw('reference_no as subject'),
            'product_id',
            'message',
            'status',
            'created_at',
        ]);

        // A chat row is created the moment the widget is opened, so skip the ones where the
        // visitor never actually left anything behind — they are noise in an inbox.
        $queries['chat'] = DB::table('chat_leads')->select([
            DB::raw("'chat' as source"),
            'id',
            'name',
            'phone',
            'email',
            DB::raw('COALESCE(product, intent) as subject'),
            DB::raw('NULL as product_id'),
            'message',
            'status',
            'created_at',
        ])->where(function ($q) {
            $q->whereNotNull('name')
                ->orWhereNotNull('phone')
                ->orWhereNotNull('email')
                ->orWhereNotNull('message');
        });

        // contacts has no status column — `seen` carries the same meaning here.
        $queries['contact'] = DB::table('contacts')->select([
            DB::raw("'contact' as source"),
            'id',
            'name',
            DB::raw('mobile_number as phone'),
            'email',
            'subject',
            DB::raw('NULL as product_id'),
            'message',
            DB::raw("CASE WHEN seen = 1 THEN 'read' ELSE 'unread' END as status"),
            'created_at',
        ]);

        if ($search) {
            $columns = [
                'inquiry' => ['customer_name', 'phone_number', 'email', 'message'],
                'quote'   => ['customer_name', 'phone_number', 'email', 'message', 'reference_no'],
                'chat'    => ['name', 'phone', 'email', 'message', 'product'],
                'contact' => ['name', 'mobile_number', 'email', 'message', 'subject'],
            ];
            foreach ($queries as $source => $query) {
                $query->where(function ($q) use ($columns, $source, $search) {
                    foreach ($columns[$source] as $column) {
                        $q->orWhere($column, 'like', "%{$search}%");
                    }
                });
            }
        }

        return $queries;
    }

    /** UNION ALL the given sub-queries into one derived table ready to order and page. */
    private static function union_of(array $queries)
    {
        $union = null;
        foreach ($queries as $query) {
            $union = $union ? $union->unionAll($query) : $query;
        }

        return DB::query()->fromSub($union, 'leads')->orderByDesc('created_at');
    }

    /**
     * One paginated, date-sorted page of leads across every source.
     *
     * @param string|null $source Restrict to a single source key, or null for all.
     */
    public static function paginate(?string $source = null, ?string $search = null, int $limit = 25)
    {
        $queries = self::source_queries($search);

        if ($source && isset($queries[$source])) {
            $queries = [$source => $queries[$source]];
        }

        $paginator = self::union_of($queries)->paginate($limit);

        self::attach_product_names($paginator->items());

        return $paginator;
    }

    /**
     * Per-source totals plus how many still need someone to act, for the dashboard cards.
     * Shape: ['quote' => ['total' => 12, 'open' => 3], ...]
     *
     * The open counts run straight off the source tables — each flow spells "not dealt with
     * yet" differently, and the union's normalised status would only obscure that.
     */
    public static function counts(): array
    {
        $open = [
            'inquiry' => DB::table('inquiries')->where('status', 'pending')->count(),
            'quote'   => DB::table('quotes')->where('status', 'requested')->count(),
            'chat'    => DB::table('chat_leads')->where('status', 'lead')->count(),
            'contact' => DB::table('contacts')->where('seen', 0)->count(),
        ];

        $counts = [];
        foreach (self::source_queries() as $source => $query) {
            $counts[$source] = [
                'total' => $query->count(),
                'open'  => $open[$source],
            ];
        }

        return $counts;
    }

    /** The newest $limit leads across every source, for the dashboard panel. */
    public static function latest(int $limit = 10)
    {
        $rows = self::union_of(self::source_queries())->limit($limit)->get();

        return self::attach_product_names($rows);
    }

    /**
     * Resolve product_id -> product name for a page of rows in one extra query, rather than
     * joining products into every arm of the union.
     */
    public static function attach_product_names($rows)
    {
        $ids = collect($rows)->pluck('product_id')->filter()->unique()->all();

        $names = $ids
            ? DB::table('products')->whereIn('id', $ids)->pluck('name', 'id')
            : collect();

        foreach ($rows as $row) {
            $row->product_name = $row->product_id ? ($names[$row->product_id] ?? null) : null;
        }

        return $rows;
    }

    /** Admin route that shows the full detail for one lead, whatever its source. */
    public static function detail_route(string $source, $id): ?string
    {
        switch ($source) {
            case 'inquiry':
                return route('admin.inquiries.view', $id);
            case 'quote':
                return route('admin.quotes.show', $id);
            case 'chat':
                return route('admin.chat-leads.show', $id);
            case 'contact':
                return route('admin.contact.view', $id);
        }

        return null;
    }

    /** Bootstrap badge class per source, so the inbox is scannable at a glance. */
    public static function source_badge(string $source): string
    {
        switch ($source) {
            case 'inquiry':
                return 'badge-soft-primary';
            case 'quote':
                return 'badge-soft-success';
            case 'chat':
                return 'badge-soft-info';
            case 'contact':
                return 'badge-soft-warning';
        }

        return 'badge-soft-dark';
    }
}
