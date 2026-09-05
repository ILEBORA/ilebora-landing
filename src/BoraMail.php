<?php
namespace Ilebora;

class BoraMail
{
    protected string $apiUrl;
    protected string $from;
    protected string $displayName;
    protected string $logFile;

    public function __construct(
        string $apiUrl = 'https://api.boracore.co.ke/v/1.0/mail/send',
        string $from = 'web@boracore.co.ke',
        string $displayName = 'Ilebora Technologies'
    ) {
        $this->apiUrl = $apiUrl;
        $this->from = $from;
        $this->displayName = $displayName;

        $this->logFile = dirname(__DIR__) . '/.logs/.mail.log';

        $this->ensureLogDirectory();
    }

    /**
     * Send an HTML email.
     */
    public function send(
        string $to,
        string $subject,
        string $message,
        ?string $replyTo = null
    ): array {

        $headers = [];

        if ($replyTo) {
            $headers[] = 'Reply-To: ' . $replyTo;
        }

        $this->log('SEND START', [
            'to'      => $to,
            'subject' => $subject,
            'replyTo' => $replyTo,
        ]);

        $response = $this->callAPI(
            'POST',
            $this->apiUrl,
            [
                'displayName' => $this->displayName,
                'title'       => $subject,
                'subject'     => $subject,
                'to'          => $to,
                'from'        => $this->from,
                'body'        => $message,
                'html'        => true,
                'attachments' => [],
                'date'        => date('Y-m-d H:i:s'),
            ],
            $headers
        );

        $this->log(
            $response['success'] ? 'SEND SUCCESS' : 'SEND FAILED',
            [
                'to'         => $to,
                'subject'    => $subject,
                'status'     => $response['status'],
                'error'      => $response['error'],
                'response'   => $response['response_json'],
                'raw'        => $response['response_raw'],
            ]
        );

        return $response;
    }

    /**
     * Generic API request.
     */
    protected function callAPI(
        string $method,
        string $url,
        array $params = [],
        array $headers = [],
        bool $asJson = true,
        bool $verifySSL = true
    ): array {

        $curl = curl_init();

        $method = strtoupper($method);

        if ($method === 'GET' && !empty($params)) {
            $url .= '?' . http_build_query($params);
        }

        curl_setopt_array($curl, [
            CURLOPT_URL            => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST  => $method,
            CURLOPT_TIMEOUT        => 30,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_SSL_VERIFYHOST => $verifySSL ? 2 : 0,
            CURLOPT_SSL_VERIFYPEER => $verifySSL,
        ]);

        if (in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'])) {

            if ($asJson) {

                $body = json_encode(
                    $params,
                    JSON_UNESCAPED_SLASHES
                );

                $headers[] = 'Content-Type: application/json';

            } else {

                $body = http_build_query($params);

                $headers[] =
                    'Content-Type: application/x-www-form-urlencoded';
            }

            curl_setopt($curl, CURLOPT_POSTFIELDS, $body);
        }

        if (!empty($headers)) {
            curl_setopt($curl, CURLOPT_HTTPHEADER, $headers);
        }

        $this->log('API REQUEST', [
            'method' => $method,
            'url'    => $url,
            'to'     => $params['to'] ?? null,
            'subject'=> $params['subject'] ?? null,
        ]);

        $response = curl_exec($curl);

        $error = curl_error($curl);

        $statusCode = curl_getinfo(
            $curl,
            CURLINFO_HTTP_CODE
        );

        curl_close($curl);

        $result = [
            'status'        => $statusCode,
            'error'         => $error ?: null,
            'success'       => !$error &&
                               $statusCode >= 200 &&
                               $statusCode < 300,
            'response_raw'  => $response,
            'response_json' => json_decode($response, true),
        ];

        $this->log('API RESPONSE', [
            'status'   => $statusCode,
            'success'  => $result['success'],
            'error'    => $result['error'],
            'response' => $result['response_json'],
            'raw'      => $response,
        ]);

        return $result;
    }

    /**
     * Write to mail log.
     */
    protected function log(
        string $event,
        array $data = []
    ): void {

        $timestamp = date('Y-m-d H:i:s');

        $entry = [
            'time'   => $timestamp,
            'event'  => $event,
            'data'   => $data,
        ];

        file_put_contents(
            $this->logFile,
            json_encode(
                $entry,
                JSON_UNESCAPED_SLASHES
                | JSON_UNESCAPED_UNICODE
            ) . PHP_EOL,
            FILE_APPEND | LOCK_EX
        );
    }

    /**
     * Make sure .logs exists.
     */
    protected function ensureLogDirectory(): void
    {
        $directory = dirname($this->logFile);

        if (!is_dir($directory)) {
            mkdir($directory, 0755, true);
        }
    }
}