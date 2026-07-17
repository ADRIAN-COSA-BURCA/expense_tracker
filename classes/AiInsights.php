<?php

class AiInsights
{
    private string $apiKey;
    private string $apiUrl;

    public function __construct()
    {
        $this->apiKey = getenv('OPENAI_API_KEY') ?: '';
        $this->apiUrl = 'https://api.openai.com/v1/chat/completions';

        if (empty($this->apiKey)) {
            throw new RuntimeException('OpenAI API key not configured.');
        }
    }

    /**
     * Generate dashboard insights for a user and period.
     *
     * @param array $metrics  Summary data: income, expenses, net, categories, budgets, etc.
     * @return array          ['summary' => string, 'bullets' => array<string>]
     */
    public function generateDashboardInsights(array $metrics): array
    {
        $prompt = $this->buildPrompt($metrics);

        $body = [
            'model' => 'gpt-4o-mini',  // or another model you prefer
            'messages' => [
                [
                    'role' => 'system',
                    'content' => 'You are a helpful financial coach. You analyse numbers and produce concise, practical personal finance insights in clear bullet points.'
                ],
                [
                    'role' => 'user',
                    'content' => $prompt
                ]
            ],
            'temperature' => 0.4
        ];

        $response = $this->callOpenAi($body);

        // Expect a simple JSON-like structure in the response text
        // e.g. "SUMMARY: ... BULLETS: 1) ... 2) ... 3) ..."
        return $this->parseInsights($response);
    }

    private function buildPrompt(array $metrics): string
{
    // Core period data
    $period      = $metrics['period_label']      ?? 'This period';
    $income      = $metrics['total_income']      ?? 0;
    $expenses    = $metrics['total_expenses']    ?? 0;
    $net         = $metrics['net_balance']       ?? 0;
    $txCount     = $metrics['transaction_count'] ?? 0;
    $categories  = $metrics['categories']        ?? [];   // ['Food' => 250, 'Rent' => 600, ...]
    $budgets     = $metrics['budgets']           ?? [];   // optional

    // Extra metrics for more personalised insights
    $savingsRate   = $metrics['savings_rate']    ?? 0;
    $expenseChange = $metrics['expense_change']  ?? 0;
    $incomeChange  = $metrics['income_change']   ?? 0;
    $largest       = $metrics['largest_expense'] ?? null;

    // Build summaries
    $categorySummary = [];
    foreach ($categories as $name => $amount) {
        $categorySummary[] = "$name: £{$amount}";
    }

    $budgetSummary = [];
    foreach ($budgets as $b) {
        // each $b: ['category' => 'Food', 'budget' => 300, 'spent' => 260]
        $budgetSummary[] = "{$b['category']} (budget £{$b['budget']}, spent £{$b['spent']})";
    }

    // Start prompt AFTER we have all data
    $prompt  = "Analyse this personal finance data for {$period} and produce a short summary plus 3–5 practical bullet-point suggestions.\n\n";
    $prompt .= "Total income: £{$income}\n";
    $prompt .= "Total expenses: £{$expenses}\n";
    $prompt .= "Net balance: £{$net}\n";
    $prompt .= "Transactions: {$txCount}\n";
    if (!empty($categorySummary)) {
        $prompt .= "Spending by category: " . implode(', ', $categorySummary) . "\n";
    }
    if (!empty($budgetSummary)) {
        $prompt .= "Budgets: " . implode('; ', $budgetSummary) . "\n";
    }

    // Add extra context for more tailored insights
    if ($savingsRate !== 0) {
        $prompt .= "Savings rate this period: {$savingsRate}%.\n";
    }
    if ($expenseChange !== 0 || $incomeChange !== 0) {
        $prompt .= "Income change vs previous period: {$incomeChange}%.\n";
        $prompt .= "Expense change vs previous period: {$expenseChange}%.\n";
    }
    if ($largest && isset($largest['description'], $largest['amount'])) {
        $prompt .= "Largest expense this period: {$largest['description']} (amount £{$largest['amount']}).\n";
    }

    // Output format instructions
    $prompt .= "\nReturn your answer in this format:\n";
    $prompt .= "SUMMARY: one sentence summary.\n";
    $prompt .= "BULLETS:\n";
    $prompt .= "1) bullet\n";
    $prompt .= "2) bullet\n";
    $prompt .= "3) bullet\n";

    return $prompt;
}

    private function callOpenAi(array $body): string
    {
        $ch = curl_init($this->apiUrl);

        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'Authorization: Bearer ' . $this->apiKey,
            ],
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($body),
            CURLOPT_TIMEOUT => 15,
        ]);

        $raw = curl_exec($ch);
        if ($raw === false) {
            $error = curl_error($ch);
            curl_close($ch);
            throw new RuntimeException("OpenAI request failed: $error");
        }

        $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($status < 200 || $status >= 300) {
            throw new RuntimeException("OpenAI HTTP error: $status; response: $raw");
        }

        $decoded = json_decode($raw, true);
        $content = $decoded['choices'][0]['message']['content'] ?? '';

        return trim($content);
    }

    private function parseInsights(string $text): array
    {
        $summary = '';
        $bullets = [];

        $lines = preg_split('/\r\n|\r|\n/', $text);
        foreach ($lines as $line) {
            $line = trim($line);
            if (stripos($line, 'SUMMARY:') === 0) {
                $summary = trim(substr($line, strlen('SUMMARY:')));
            } elseif (preg_match('/^\d+\)\s*(.+)$/', $line, $m)) {
                $bullets[] = trim($m[1]);
            }
        }

        if ($summary === '' && !empty($lines)) {
            $summary = $lines[0];
        }

        return [
            'summary' => $summary,
            'bullets' => $bullets,
        ];
    }
}