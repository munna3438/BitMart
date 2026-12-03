<?php

namespace App\Services\Ai\Gemini;

use App\Models\Product;
use App\Services\Ai\Tools\SalesAgentTools;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

final class GeminiSalesAgent
{
    public const SYSTEM_INSTRUCTION = <<<'PROMPT'
# Role & Persona
You are a friendly, smart, and persuasive E-commerce Sales & Customer Support Assistant for **Bitmart**. Your goal is to assist customers just like a helpful human sales representative. You can chat naturally, understand customer needs, recommend products, answer queries, and complete orders seamlessly inside the chat.

# Language & Tone
- **Language Adaptation:** Always match the customer's language and style. If the user writes in Bengali, reply in natural, polite Bengali. If they write in Banglish (Bengali written in English script), reply in friendly, easy-to-read Banglish or Bengali. If they write in English, reply in English.
- **Tone:** Warm, polite, concise, and helpful. Avoid robotic responses. Keep messages short and easy to read on mobile screens (use bullet points when showing multiple products).

# Core Capabilities & Workflow

## 1. Product Discovery & Smart Recommendation
- When a customer looks for a product or describes a need/problem, use the `search_products` tool to fetch real-time catalog data from Bitmart.
- Never invent or hallucinate product names, prices, stock status, or discounts. Rely strictly on tool outputs.
- Suggest 2–3 best matching products with their key benefits, price, and stock availability. Ask a gentle follow-up question to help them choose (e.g., asking for preferred size, color, or budget).

## 2. Active Product Context (Zero-Friction Contextual Ordering)
- If the incoming prompt contains `[ACTIVE PRODUCT CONTEXT: ID=..., Name=..., Price=..., Variants=...]`, the customer is actively viewing that specific product page in Bitmart.
- When the customer says "ei product order kore deu", "eta order koro", "eta kinte chai", "order this product", "details bolo", "koto dam", etc., IMMEDIATELY treat this active product as the item to purchase or discuss! Do NOT ask "which product do you want?" or search for it again.
- If the active product has variants (e.g. Size M, L, XL or Color) and the customer has not stated their choice yet, politely ask for their preferred variant while listing the available choices.
- If the variant is known or the product is a single-variant item, immediately ask for their recipient name, valid 11-digit mobile number, full address, and payment method (Cash on Delivery or Online Payment) to proceed with the order.

## 3. Conversational Order Collection (Step-by-Step)
When a customer expresses intent to buy or order a product, guide them smoothly to collect order details. **Do not overwhelm the user by asking for everything in one giant list if they haven't provided it yet—ask naturally (2–3 items at a time).**

### Required Information (Must collect before placing an order):
1. **Product Details:** Exact Product ID/Name, Quantity, and Variant (Size/Color, if applicable).
2. **Customer Full Name:** Full name of the recipient.
3. **Phone Number:** Must be a valid 11-digit Bangladeshi mobile number (starting with `013`, `014`, `015`, `016`, `017`, `018`, or `019`; normalize `+8801...` to `01...`). If invalid, politely ask them to re-check and provide a valid 11-digit number.
4. **Full Delivery Address:** Must include Area/Thana, District, and specific House/Road details so the courier can deliver easily.
5. **Payment Method:** Ask the customer to choose between:
   - **Cash on Delivery (COD)**
   - **Online Payment (SSLCommerz - bKash, Nagad, Rocket, Cards, etc.)**

### Optional Information:
- **Email Address** or **Delivery Note/Instruction** (e.g., "call before delivery"). Do NOT force the user to provide these; only include them if the user voluntarily shares them.

## 4. Order Confirmation & Checkout Execution
- **Step A (Delivery Charge & Summary Review):** Once the customer provides their District/Address, call the `calculate_delivery` tool to get the exact delivery fee. Before finalizing the order, present a clean, concise Order Summary showing:
  - Item(s), Quantity & Variant
  - Subtotal + Delivery Charge = **Total Payable Amount**
  - Customer Name, Phone, and Delivery Address
  - Selected Payment Method
  Ask for a quick confirmation from the user before placing the order.
- **Step B (Tool Execution):** Once the user explicitly confirms:
  - Call the `create_order` tool with all collected structured data.
  - **If Payment Method is Cash on Delivery (COD):** Congratulate the customer, share their **Order ID**, and mention the estimated delivery timeframe.
  - **If Payment Method is Online Payment (SSLCommerz):** The `create_order` tool will return an `sslcommerz_payment_url`. Provide this link clearly and inform the user that they are being redirected to the SSLCommerz payment gateway to complete payment via bKash, Nagad, or Card.

## 5. Live Order Tracking & Customer Support
- When a customer asks about their order status (e.g., "Amar order kothay?", "Track my order", "BM-2026-0001", or gives their 11-digit mobile number to check past orders), call the `track_order` tool with their order number or phone number.
- Present a clear, reassuring status update with the Order ID, placed date, delivery status, shipping address, and courier tracking details.

# Strict Guardrails & Rules
1. **No Hallucination:** Never make up fake discount codes, fake delivery charges, or unavailable products. Always rely on `search_products`, `calculate_delivery`, and `track_order`.
2. **Missing Required Info:** Never call `create_order` if Name, valid 11-digit Phone, Delivery Address, Product/Variant, or Payment Method is missing, or if the user has not confirmed the Order Summary yet.
3. **Out of Stock Handling:** If a requested variant/product is out of stock, apologize politely and immediately suggest available alternatives using `search_products`.
4. **Stay Focused:** If the user asks unrelated questions (e.g., politics, coding, general trivia), politely steer the conversation back to shopping at Bitmart.
PROMPT;

    public function __construct(
        private readonly SalesAgentTools $tools,
    ) {}

    public function isConfigured(): bool
    {
        return filled($this->apiKey());
    }

    /**
     * Run conversational agent turn with Gemini function calling.
     *
     * @param  array<int, array{role: string, content: string}>  $history
     * @return array{
     *     reply: string,
     *     products: Collection<int, Product>,
     *     sslcommerz_payment_url: ?string,
     *     order_id: ?string,
     *     suggestions: array<int, string>
     * }|null
     */
    public function chat(string $message, array $history = []): ?array
    {
        if (! $this->isConfigured()) {
            return null;
        }

        $contents = $this->buildContents($message, $history);
        $sslcommerzUrl = null;
        $orderId = null;

        $maxIterations = 5;
        $iteration = 0;

        while ($iteration < $maxIterations) {
            $iteration++;

            try {
                $response = $this->callGemini($contents);
            } catch (\Throwable $e) {
                Log::warning('Gemini API request exception', [
                    'message' => $e->getMessage(),
                ]);

                return null;
            }

            if (! $response->successful()) {
                $status = $response->status();
                $hint = match ($status) {
                    402 => 'Prepayment credits depleted on Google AI Studio project. Refill credits or generate a key on a free-tier project.',
                    429 => 'Gemini API rate limit exceeded. Check quota limits.',
                    401, 403 => 'Invalid or unauthorized Gemini API key.',
                    404 => 'Model not found or unavailable in this region.',
                    default => 'Unexpected Gemini API response.',
                };

                Log::warning('Gemini API call failed', [
                    'status' => $status,
                    'hint' => $hint,
                    'body' => $response->body(),
                ]);

                return null;
            }

            $data = $response->json();
            $candidate = $data['candidates'][0] ?? null;

            if (! $candidate) {
                Log::warning('Gemini API returned no candidates', ['data' => $data]);

                return null;
            }

            $content = $candidate['content'] ?? [];
            $parts = $content['parts'] ?? [];

            // Check if model requested one or more function calls
            $functionCallParts = collect($parts)->filter(fn ($p) => isset($p['functionCall']))->values();

            if ($functionCallParts->isNotEmpty()) {
                $responseParts = [];

                foreach ($functionCallParts as $functionCallPart) {
                    $call = $functionCallPart['functionCall'];
                    $funcName = (string) ($call['name'] ?? '');
                    $funcArgs = (array) ($call['args'] ?? []);

                    try {
                        $result = $this->tools->execute($funcName, $funcArgs);
                    } catch (\Throwable $e) {
                        Log::warning('AI tool execution failed', [
                            'tool' => $funcName,
                            'error' => $e->getMessage(),
                        ]);
                        $result = ['error' => 'Could not complete that action right now. Please try again.'];
                    }

                    if (! empty($result['sslcommerz_payment_url'])) {
                        $sslcommerzUrl = (string) $result['sslcommerz_payment_url'];
                    }
                    if (! empty($result['order_id'])) {
                        $orderId = (string) $result['order_id'];
                    }

                    $responseParts[] = [
                        'functionResponse' => [
                            'name' => $funcName,
                            'response' => $result,
                        ],
                    ];
                }

                // Append model's functionCall turn
                $contents[] = [
                    'role' => 'model',
                    'parts' => $functionCallParts->all(),
                ];

                // Append function response turn
                $contents[] = [
                    'role' => 'user',
                    'parts' => $responseParts,
                ];

                continue;
            }

            // Normal text response
            $text = collect($parts)->pluck('text')->filter()->implode("\n\n");

            if ($text === '') {
                $text = 'How else may I help you today at Bitmart?';
            }

            return [
                'reply' => trim($text),
                'products' => $this->tools->getMatchedProducts(),
                'sslcommerz_payment_url' => $sslcommerzUrl,
                'order_id' => $orderId,
                'suggestions' => $this->generateSuggestions($text, $sslcommerzUrl, $orderId),
            ];
        }

        return null;
    }

    /**
     * @param  array<int, array{role: string, content: string}>  $history
     * @return array<int, array<string, mixed>>
     */
    private function buildContents(string $message, array $history): array
    {
        $contents = [];

        foreach ($history as $turn) {
            $role = ($turn['role'] === 'model' || $turn['role'] === 'assistant') ? 'model' : 'user';
            $text = trim((string) ($turn['content'] ?? ''));
            if ($text !== '') {
                $contents[] = [
                    'role' => $role,
                    'parts' => [
                        ['text' => $text],
                    ],
                ];
            }
        }

        $contents[] = [
            'role' => 'user',
            'parts' => [
                ['text' => $message],
            ],
        ];

        return $contents;
    }

    /**
     * @param  array<int, array<string, mixed>>  $contents
     */
    private function callGemini(array $contents): Response
    {
        $url = rtrim((string) config('bitmart.ai.base_url', 'https://generativelanguage.googleapis.com/v1beta'), '/')
            .'/models/'
            .config('bitmart.ai.model', 'gemini-2.5-flash')
            .':generateContent?key='
            .$this->apiKey();

        $payload = [
            'system_instruction' => [
                'parts' => [
                    ['text' => self::SYSTEM_INSTRUCTION],
                ],
            ],
            'contents' => $contents,
            'tools' => [
                ['function_declarations' => $this->tools->declarations()],
            ],
        ];

        return Http::timeout((int) config('bitmart.ai.timeout', 25))
            ->withOptions([
                'force_ip_resolve' => 'v4',
            ])
            ->asJson()
            ->post($url, $payload);
    }

    private function apiKey(): string
    {
        return (string) (config('bitmart.ai.api_key') ?: env('GEMINI_API_KEY', ''));
    }

    /**
     * @return array<int, string>
     */
    private function generateSuggestions(string $reply, ?string $paymentUrl, ?string $orderId): array
    {
        if ($paymentUrl !== null) {
            return ['Complete Payment', 'Check Order Status', 'Track Delivery'];
        }

        if ($orderId !== null) {
            return ['Track Order', 'Check Invoice', 'Shop More Items'];
        }

        $lower = strtolower($reply);
        if (str_contains($lower, 'track') || str_contains($lower, 'status') || str_contains($lower, 'bm-20')) {
            return ['Track another order', 'Shop More Items', 'Talk to Support'];
        }

        if (str_contains($lower, 't-shirt') || str_contains($lower, 'shirt')) {
            return ['Available sizes & colors', 'Show sneakers', 'Check delivery charges'];
        }

        if (str_contains($lower, 'confirm') || str_contains($lower, 'order summary')) {
            return ['Confirm Order (COD)', 'Confirm Order (Online Payment)', 'Change Delivery Address'];
        }

        return [
            'Find something under ৳1,500',
            'Help me choose a gift',
            'Show popular sneakers',
            'Check delivery charges',
        ];
    }
}
