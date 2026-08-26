<?php

namespace App\Http\Controllers\Admin;

use App\CPU\LeadManager;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Inquiry; // Grabbing your legacy Model structure!

class InquiryController extends Controller
{
    /**
     * The unified lead inbox — every enquiry the site captures, whichever form it came
     * through (product enquiry, RFQ quote request, chatbot, contact form), in one
     * date-sorted list. Each row links back to its own source screen for the actions
     * specific to it. See App\CPU\LeadManager for how the four tables are merged.
     */
    public function index(Request $request)
    {
        $source = $request->get('source');
        $search = $request->get('search');

        if ($source && !array_key_exists($source, LeadManager::SOURCES)) {
            $source = null;
        }

        $leads = LeadManager::paginate($source, $search)
            ->appends(['source' => $source, 'search' => $search]);

        $counts = LeadManager::counts();

        return view('admin-views.inquiries.list', compact('leads', 'counts', 'source', 'search'));
    }

    // This loads the specific details when the founder clicks "View" on one lead
    public function view($id)
    {
        $lead = Inquiry::findOrFail($id);

        return view('admin-views.inquiries.view', compact('lead'));
    }
}
