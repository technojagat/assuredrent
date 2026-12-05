<?php

namespace Database\Seeders;

use App\Models\ChatbotFaq;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ChatbotFaqSeeder extends Seeder
{
    public function run(): void
    {
        DB::table('chatbot_faqs')->truncate();

        $faqs = [
            // General Questions
            ['category' => 'General', 'question' => 'What is AssuredRent?', 'answer' => 'AssuredRent is a rental verification platform designed to help landlords and tenants make more informed rental decisions through identity, income, credit, background, and other verification services.', 'keywords' => ['what is assuredrent', 'about assuredrent', 'what does assuredrent do']],
            ['category' => 'General', 'question' => 'Who can use AssuredRent?', 'answer' => 'AssuredRent can be used by landlords, tenants, property managers, realtors, and other rental professionals.', 'keywords' => ['who can use', 'target audience', 'is it for me']],
            ['category' => 'General', 'question' => 'How does AssuredRent work?', 'answer' => 'Landlords can create a property listing and request verification services for applicants. Tenants can complete their registration and provide the required information and documents for verification.', 'keywords' => ['how does this work', 'how it works', 'process']],
            ['category' => 'General', 'question' => 'Is AssuredRent available across Canada?', 'answer' => 'AssuredRent is designed for the Canadian rental market. Availability of specific verification services may vary by province.', 'keywords' => ['canada', 'available', 'location', 'provinces']],

            // Tenant Questions
            ['category' => 'Tenant', 'question' => 'How do I apply for a rental property?', 'answer' => 'Find the property you\'re interested in, complete your application, and provide the required information and documents requested by the landlord.', 'keywords' => ['apply', 'rental application', 'how to apply']],
            ['category' => 'Tenant', 'question' => 'What documents do I need to provide?', 'answer' => 'Depending on the verification requested, you may need: Government-issued ID, Proof of income, Recent paystubs, Recent bank statements, Employment information, or Other supporting documents.', 'keywords' => ['documents', 'required documents', 'what do i need']],
            ['category' => 'Tenant', 'question' => 'Why do I need to verify my identity?', 'answer' => 'Identity verification helps landlords confirm that an applicant is the person they claim to be and helps reduce rental fraud.', 'keywords' => ['verify identity', 'why id', 'identity check']],
            ['category' => 'Tenant', 'question' => 'Why do I need to provide proof of income?', 'answer' => 'Income verification helps landlords assess whether an applicant has sufficient income to meet the rental obligations.', 'keywords' => ['proof of income', 'why income', 'salary proof']],
            ['category' => 'Tenant', 'question' => 'What documents can I use as government-issued ID?', 'answer' => 'Examples include a driver\'s licence, passport, or Permanent Resident Card, depending on the verification requirements.', 'keywords' => ['government id', 'types of id', 'acceptable id']],
            ['category' => 'Tenant', 'question' => 'How many paystubs do I need to provide?', 'answer' => 'The required number may depend on the landlord or the specific verification service. AssuredRent will show the documents required during the application process.', 'keywords' => ['how many paystubs', 'paystubs required']],
            ['category' => 'Tenant', 'question' => 'How many bank statements are required?', 'answer' => 'Where bank statements are requested, the application will specify the required period, such as the most recent three months.', 'keywords' => ['bank statements', 'how many statements']],

            // Background & Verification
            ['category' => 'Verification', 'question' => 'What is a tenant background check?', 'answer' => 'A tenant background check can help landlords review information relevant to a rental application, subject to applicable laws and availability.', 'keywords' => ['background check', 'what is background']],
            ['category' => 'Verification', 'question' => 'Can AssuredRent verify employment income?', 'answer' => 'Yes, AssuredRent can facilitate income/employment verification where the applicable service and information are available.', 'keywords' => ['check employment', 'verify income']],
            ['category' => 'Verification', 'question' => 'Can AssuredRent check a tenant\'s credit score?', 'answer' => 'Credit verification may be available as part of the services offered, subject to the applicable authorization and requirements.', 'keywords' => ['credit score', 'check credit']],
            ['category' => 'Verification', 'question' => 'Can AssuredRent check rental history?', 'answer' => 'Rental-history information may be requested or provided depending on the service and information available.', 'keywords' => ['rental history', 'past rentals']],
            ['category' => 'Verification', 'question' => 'Can AssuredRent search Landlord and Tenant Board records?', 'answer' => 'AssuredRent may provide access to publicly available rental-related information where legally permitted. Availability and coverage can vary.', 'keywords' => ['ltb records', 'landlord and tenant board']],
            ['category' => 'Verification', 'question' => 'Does AssuredRent guarantee that a tenant will pay rent?', 'answer' => 'No. Verification services help provide information for decision-making but do not guarantee a tenant\'s future payment or behaviour.', 'keywords' => ['guarantee rent', 'will they pay']],
            ['category' => 'Verification', 'question' => 'Does AssuredRent guarantee that a landlord is legitimate?', 'answer' => 'AssuredRent verification tools can help users make informed decisions, but users should conduct their own due diligence.', 'keywords' => ['guarantee landlord', 'legitimate landlord']],

            // Privacy & Security
            ['category' => 'Privacy', 'question' => 'Is my information secure?', 'answer' => 'AssuredRent is designed to protect user information and handle personal information in accordance with applicable privacy requirements.', 'keywords' => ['secure', 'safe', 'privacy', 'security']],
            ['category' => 'Privacy', 'question' => 'Who can see my documents?', 'answer' => 'Access to documents and personal information should be limited to authorized parties and used for the purposes permitted by the applicable service and consent.', 'keywords' => ['see documents', 'who has access']],
            ['category' => 'Privacy', 'question' => 'Can I delete my information?', 'answer' => 'Requests concerning personal information should be handled according to AssuredRent\'s privacy policy and applicable privacy laws.', 'keywords' => ['delete information', 'privacy request', 'remove data']],
            ['category' => 'Privacy', 'question' => 'Does AssuredRent share my personal information?', 'answer' => 'Personal information is handled according to AssuredRent\'s privacy policy and applicable legal requirements.', 'keywords' => ['share information', 'third parties']],

            // Landlord Questions
            ['category' => 'Landlord', 'question' => 'How do I register as a landlord?', 'answer' => 'Click Register and select the landlord option. Complete the registration process and provide the required information.', 'keywords' => ['register landlord', 'how to register']],
            ['category' => 'Landlord', 'question' => 'How do I add my property?', 'answer' => 'After registering, log in to your landlord account and use the property-management/listing section to add your rental property.', 'keywords' => ['add property', 'list property']],
            ['category' => 'Landlord', 'question' => 'How can I verify a prospective tenant?', 'answer' => 'You can select the appropriate verification services for the applicant and request the required checks.', 'keywords' => ['verify prospective tenant', 'i want to verify a tenant']],
            ['category' => 'Landlord', 'question' => 'What tenant verification services are available?', 'answer' => 'Depending on availability, services may include: Identity verification, Income verification, Employment verification, Credit verification, Background checks, and Rental-related record searches.', 'keywords' => ['available services', 'types of verification']],
            ['category' => 'Landlord', 'question' => 'Can I request more than one verification?', 'answer' => 'Yes, where available, landlords can request multiple verification services for an applicant.', 'keywords' => ['multiple verifications', 'more than one']],
            ['category' => 'Landlord', 'question' => 'How long does verification take?', 'answer' => 'Processing time depends on the type of verification, information provided, and the availability of the underlying data source.', 'keywords' => ['how long', 'verification time', 'processing time']],
            ['category' => 'Landlord', 'question' => 'Can I verify a tenant before accepting their rental application?', 'answer' => 'Yes, verification can be requested as part of your rental application process, subject to applicable consent and legal requirements.', 'keywords' => ['before accepting', 'pre-verify']],
            ['category' => 'Landlord', 'question' => 'Can I use AssuredRent for multiple properties?', 'answer' => 'Yes, AssuredRent can be designed to support landlords and property managers managing multiple rental properties.', 'keywords' => ['multiple properties', 'many properties']],

            // Payment & Pricing
            ['category' => 'Pricing', 'question' => 'How much does AssuredRent cost?', 'answer' => 'The cost depends on the verification service selected. Please check the current pricing displayed on AssuredRent.', 'keywords' => ['cost', 'pricing', 'price', 'how much']],
            ['category' => 'Pricing', 'question' => 'Who pays for tenant verification?', 'answer' => 'The person responsible for the verification fee may depend on the service and arrangement between the landlord and tenant, subject to applicable provincial rules.', 'keywords' => ['who pays', 'fee responsibility']],
            ['category' => 'Pricing', 'question' => 'Can I get a refund?', 'answer' => 'Refund eligibility depends on the service purchased and AssuredRent\'s refund policy.', 'keywords' => ['refund', 'money back']],
            ['category' => 'Pricing', 'question' => 'Do I receive a receipt?', 'answer' => 'A receipt may be provided for eligible transactions according to the payment process.', 'keywords' => ['receipt', 'invoice']],

            // Account & Technical Support
            ['category' => 'Support', 'question' => 'I forgot my password. What should I do?', 'answer' => 'Click Forgot Password on the login page and follow the instructions to reset your password.', 'keywords' => ['forgot password', 'reset password', 'password']],
            ['category' => 'Support', 'question' => 'I cannot log in. What should I do?', 'answer' => 'Check your email address and password first. If you continue to experience problems, contact AssuredRent support.', 'keywords' => ['cannot log in', 'login issue', 'cant login']],
            ['category' => 'Support', 'question' => 'I uploaded the wrong document. Can I replace it?', 'answer' => 'Depending on the status of your application, you may be able to replace or re-upload the document. Contact support if the option is unavailable.', 'keywords' => ['wrong document', 'replace document', 're-upload']],
            ['category' => 'Support', 'question' => 'My verification is taking too long. What should I do?', 'answer' => 'Check the status of your request in your AssuredRent account. If it remains pending beyond the expected processing time, contact support.', 'keywords' => ['taking too long', 'verification pending', 'stuck']],
            ['category' => 'Support', 'question' => 'How do I contact AssuredRent?', 'answer' => 'You can contact AssuredRent through the support/contact options provided on the website.', 'keywords' => ['contact', 'support', 'helpdesk']]
        ];

        foreach ($faqs as $faq) {
            ChatbotFaq::create([
                'category' => $faq['category'],
                'question' => $faq['question'],
                'answer'   => $faq['answer'],
                'keywords' => $faq['keywords'],
                'is_active' => true,
            ]);
        }
    }
}
