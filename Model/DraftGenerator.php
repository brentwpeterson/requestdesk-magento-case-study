<?php
declare(strict_types=1);

namespace RequestDesk\CaseStudy\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Encryption\EncryptorInterface;
use Magento\Framework\HTTP\Client\Curl;

class DraftGenerator
{
    private const URL = 'https://app.requestdesk.ai/api/case-study-wizard';

    public function __construct(
        private readonly Curl $client,
        private readonly ScopeConfigInterface $config,
        private readonly EncryptorInterface $encryptor
    ) {
    }

    public function generate(array $answers): string
    {
        $encrypted = $this->config->getValue('qoliber_casestudy/settings/wizard_key');
        if (!$encrypted || empty($answers['merchant'])) {
            throw new \InvalidArgumentException('Missing wizard configuration or merchant.');
        }
        $token = $this->encryptor->decrypt($encrypted);
        if (!$token) {
            throw new \RuntimeException('Wizard unavailable.');
        }
        $this->client->setHeaders(['Content-Type' => 'application/json', 'Authorization' => 'Bearer ' . $token]);
        $this->client->setTimeout(90);
        $session = $this->send('', ['client_name' => $answers['merchant']]);
        $id = $session['case_study']['id'] ?? '';
        if (!preg_match('/^[a-zA-Z0-9_-]+$/D', $id)) {
            throw new \UnexpectedValueException('Invalid wizard session.');
        }
        $this->send('/' . $id, array_filter([
            'challenge_summary' => $answers['challenge'] ?? '',
            'solution_summary' => $answers['solution'] ?? '',
            'results_summary' => $answers['results'] ?? '',
            'additional_instructions' => "Use only supplied facts. Omit missing figures. Do not invent quotes.\n"
                . "Approved quote: " . ($answers['quote'] ?? '') . "\nSource: " . ($answers['source'] ?? ''),
        ]), 'PUT');
        $result = $this->send('/' . $id . '/generate', ['regenerate' => false]);
        $html = preg_replace('~</(?:p|li|h[1-6])>|<br\s*/?>~i', "\n\n", (string) ($result['content'] ?? ''));
        return trim(html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }

    private function send(string $path, array $body, string $method = 'POST'): array
    {
        $this->client->setOption(CURLOPT_CUSTOMREQUEST, $method);
        $this->client->post(self::URL . $path, json_encode($body, JSON_THROW_ON_ERROR));
        if ($this->client->getStatus() < 200 || $this->client->getStatus() >= 300) {
            throw new \RuntimeException('RequestDesk did not accept the request.');
        }
        $response = json_decode($this->client->getBody(), true, 32, JSON_THROW_ON_ERROR);
        if (empty($response['success'])) {
            throw new \RuntimeException('RequestDesk could not generate this draft.');
        }
        return $response;
    }
}
