<?php

namespace App\Http\Controllers;

use App\Models\ChatbotFaq;
use Illuminate\Http\Request;

class ChatbotController extends Controller
{
    public function message(Request $request)
    {
        $request->validate([
            'message' => 'required|string|max:500',
        ]);

        $message = strtolower(trim($request->message));

        // 0. Handle generic affirmative (e.g. "yes") based on session state
        if (in_array($message, ['yes', 'yeah', 'yep', 'sure', 'ok', 'okay'])) {
            $lastCategory = $request->session()->get('chatbot_last_category');
            
            if ($lastCategory) {
                $otherFaqs = ChatbotFaq::where('category', $lastCategory)->where('is_active', true)->inRandomOrder()->limit(3)->get();
                if ($otherFaqs->isNotEmpty()) {
                    $buttons = "";
                    foreach ($otherFaqs as $f) {
                        $buttons .= "<button class='quick-btn' data-question='".htmlspecialchars($f->question)."'>".htmlspecialchars($f->question)."</button><br>";
                    }
                    return response()->json([
                        'success' => true,
                        'question' => $message,
                        'answer' => "Great! Here are some other questions about $lastCategory:<br><br>" . $buttons
                    ]);
                }
            }
            
            return response()->json([
                'success' => true,
                'question' => $message,
                'answer' => "Great! What else would you like to know?<br><br>
                             <button class='quick-btn' data-question='I am a landlord'><i class='bi bi-house-door'></i> I'm a Landlord</button><br>
                             <button class='quick-btn' data-question='I am a tenant'><i class='bi bi-person'></i> I'm a Tenant</button><br>
                             <button class='quick-btn' data-question='How much does AssuredRent cost?'><i class='bi bi-credit-card'></i> Pricing</button>"
            ]);
        }

        // 1. Check exact intent / Conversational menus first
        if ($message === 'i am a landlord' || $message === 'i\'m a landlord' || $message === 'landlord') {
            $request->session()->put('chatbot_last_category', 'Landlord');
            return response()->json([
                'success' => true,
                'question' => 'I am a landlord',
                'answer' => "Great! How can I help you today as a landlord?<br><br>
                             <button class='quick-btn' data-question='How can I verify a tenant?'><i class='bi bi-search'></i> Verify a Tenant</button><br>
                             <button class='quick-btn' data-question='How much does AssuredRent cost?'><i class='bi bi-credit-card'></i> Pricing</button><br>
                             <button class='quick-btn' data-question='How does AssuredRent work?'><i class='bi bi-bar-chart'></i> How it works</button>"
            ]);
        }

        if ($message === 'i am a tenant' || $message === 'i\'m a tenant' || $message === 'tenant') {
            $request->session()->put('chatbot_last_category', 'Tenant');
            return response()->json([
                'success' => true,
                'question' => 'I am a tenant',
                'answer' => "Awesome! How can I help you today as a tenant?<br><br>
                             <button class='quick-btn' data-question='How do I apply for a rental property?'><i class='bi bi-house-door'></i> Apply for Rental</button><br>
                             <button class='quick-btn' data-question='Is my information secure?'><i class='bi bi-shield-lock'></i> Privacy & Security</button>"
            ]);
        }

        // 2. Database Keyword and Intent Matching
        $faqs = ChatbotFaq::where('is_active', true)->get();

        $bestMatch = null;
        $bestScore = 0;

        foreach ($faqs as $faq) {
            $score = 0;
            $keywords = $faq->keywords ?? [];

            // Keyword Matching (High Weight)
            foreach ($keywords as $keyword) {
                $keyword = strtolower($keyword);
                if (str_contains($message, $keyword)) {
                    $score += 10;
                }
            }

            // Question Words Matching (Lower Weight)
            $questionWords = preg_split('/\s+/', strtolower($faq->question));
            foreach ($questionWords as $word) {
                $word = preg_replace('/[^a-z0-9]/', '', $word);
                if (strlen($word) < 3) {
                    continue; // Skip very short words like 'is', 'a'
                }
                if (str_contains($message, $word)) {
                    $score += 1;
                }
            }

            if ($score > $bestScore) {
                $bestScore = $score;
                $bestMatch = $faq;
            }
        }

        // 3. Threshold check
        if (!$bestMatch || $bestScore < 3) {
            return response()->json([
                'success' => false,
                'answer' => "I'm sorry, I couldn't find an answer to that question in my current knowledge base. For further assistance, please contact our support team at <a href='mailto:support@assuredrent.com'>support@assuredrent.com</a>.",
            ]);
        }

        $request->session()->put('chatbot_last_category', $bestMatch->category);

        $extraHtml = "<br><br>
                      <strong>Need to get started?</strong><br>
                      <a href='/login' style='text-decoration:underline; font-weight:bold; color:var(--primary-color, #0d3b66);'>Login</a> or 
                      <a href='/register' style='text-decoration:underline; font-weight:bold; color:var(--primary-color, #0d3b66);'>Register</a>
                      <br><br><em>Do you have any other questions?</em>";

        return response()->json([
            'success' => true,
            'question' => $bestMatch->question,
            'answer' => $bestMatch->answer . $extraHtml,
        ]);
    }
}
