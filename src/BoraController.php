<?php
namespace Ilebora;

use Twig\Environment;
use Twig\Loader\FilesystemLoader;

class BoraController
{
    protected function twig(): Environment
    {
        static $twig;

        if (!$twig) {

            $loader = new FilesystemLoader(
                __DIR__ . '/../views'
            );

            $twig = new Environment($loader, [
                'cache' => false,
                'debug' => true,
            ]);
        }

        return $twig;
    }

    protected function render(
        string $template,
        array $data = []
    ): void {
    
        $data['version'] = APP_VERSION;
    
        $basePath = '/' . trim(
            $_ENV['APP_BASE_PATH'] ?? '/',
            '/'
        );
    
        $data['base_url'] = $basePath === '/'
            ? '/'
            : $basePath . '/';
    
        echo $this->twig()->render(
            $template,
            $data
        );
    }

    protected function renderO(
        string $template,
        array $data = []
    ): void {

        $data['version'] = APP_VERSION;

        echo $this->twig()->render(
            $template,
            $data
        );
    }


    // --------------------------------------------------
    // PAGES
    // --------------------------------------------------

    public function home(): void
    {
        $this->render('home.twig', [
            'page' => 'home',
            'title' => 'Ilebora Technologies',
        ]);
    }


    public function about(): void
    {
        $this->render('about.twig', [
            'page' => 'about',
            'title' => 'About Us | Ilebora Technologies',
        ]);
    }


    public function solutions(): void
    {
        $this->render('solutions.twig', [
            'page' => 'solutions',
            'title' => 'Solutions | Ilebora Technologies',
        ]);
    }


    public function impact(): void
    {
        $this->render('impact.twig', [
            'page' => 'impact',
            'title' => 'Impact | Ilebora Technologies',
        ]);
    }


    public function contact(): void
    {
        $this->render('contact.twig', [
            'page' => 'contact',
            'title' => 'Get Started | Ilebora Technologies',
        ]);
    }


    // --------------------------------------------------
    // ASSETS
    // --------------------------------------------------

    public function assets(): void
    {
        echo 'Assets';
    }


    public static function libs(
        $lib,
        $version,
        $type,
        $file
    ): void {

        $filePath =
            'assets/libs/' .
            $lib . '/' .
            $version . '/' .
            $type . '/' .
            $file . '.' .
            $type;


        if (!file_exists($filePath)) {

            http_response_code(404);
            exit;
        }


        $fileModified = filemtime($filePath);

        header(
            'Last-Modified: ' .
            gmdate(
                'D, d M Y H:i:s',
                $fileModified
            ) .
            ' GMT'
        );


        if (
            isset($_SERVER['HTTP_IF_MODIFIED_SINCE']) &&
            strtotime($_SERVER['HTTP_IF_MODIFIED_SINCE']) >= $fileModified
        ) {

            http_response_code(304);
            exit;
        }


        self::getMimeType($type);

        header(
            'Cache-Control: public, max-age=604800'
        );

        readfile($filePath);
    }


    public static function plugins(
        $lib,
        $plugin,
        $type,
        $version
    ): void {

        $filePath =
            'assets/plugins/' .
            $lib . '/' .
            $plugin . '/' .
            $version . '/' .
            $type .
            '/index.js';


        if (!file_exists($filePath)) {

            http_response_code(404);
            exit;
        }


        self::getMimeType($type);

        header(
            'Cache-Control: public, max-age=604800'
        );

        readfile($filePath);
    }


    public static function getMimeType($type): void
    {
        switch ($type) {

            case 'css':
            case 'css-h':
            case 'css-f':

                header('Content-Type: text/css');
                break;


            case 'js':
            case 'js-h':
            case 'js-f':

                header(
                    'Content-Type: application/javascript'
                );

                break;
        }
    }

    //
    public function submitContact()
    {
        $this->limit();

        header('Content-Type: application/json');

        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $subject = trim($_POST['subject'] ?? '');
        $message = trim($_POST['message'] ?? '');


        // Name
        if ($name === '') {

            http_response_code(422);

            echo json_encode([
                'success' => false,
                'message' => 'Please enter your name.'
            ]);

            return;
        }


        // Email
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

            http_response_code(422);

            echo json_encode([
                'success' => false,
                'message' => 'Please enter a valid email address.'
            ]);

            return;
        }


        // Message
        if ($message === '') {

            http_response_code(422);

            echo json_encode([
                'success' => false,
                'message' => 'Please tell us a little about your project.'
            ]);

            return;
        }


        /*
        * Basic length protection
        */

        if (mb_strlen($name) > 150) {

            http_response_code(422);

            echo json_encode([
                'success' => false,
                'message' => 'Your name is too long.'
            ]);

            return;
        }


        if (mb_strlen($subject) > 200) {

            http_response_code(422);

            echo json_encode([
                'success' => false,
                'message' => 'Your subject is too long.'
            ]);

            return;
        }


        if (mb_strlen($message) > 10000) {

            http_response_code(422);

            echo json_encode([
                'success' => false,
                'message' => 'Your message is too long.'
            ]);

            return;
        }

        // $companyUrl = trim($_POST['company_url'] ?? '');

        // if ($companyUrl !== '') {

        //     // Bot detected.
        //     http_response_code(422);

        //     echo json_encode([
        //         'success' => false,
        //         'message' => 'Unable to process your request.'
        //     ]);

        //     return;
        // }

        $formTime = (int) ($_POST['form_time'] ?? 0);

        $elapsed = time() - $formTime;

        if ($formTime <= 0 || $elapsed < 3) {

            http_response_code(422);
        
            echo json_encode([
                'success' => false,
                'message' => 'Please take a moment and try again.'
            ]);
        
            return;
        }


        /*
        * Escape user input before putting it into HTML
        */

        $safeName = htmlspecialchars(
            $name,
            ENT_QUOTES | ENT_SUBSTITUTE,
            'UTF-8'
        );

        $safeEmail = htmlspecialchars(
            $email,
            ENT_QUOTES | ENT_SUBSTITUTE,
            'UTF-8'
        );

        $safeSubject = htmlspecialchars(
            $subject,
            ENT_QUOTES | ENT_SUBSTITUTE,
            'UTF-8'
        );

        $safeMessage = nl2br(
            htmlspecialchars(
                $message,
                ENT_QUOTES | ENT_SUBSTITUTE,
                'UTF-8'
            )
        );


        $body = "
            <h2>New Ilebora Website Enquiry</h2>

            <p>
                <strong>Name:</strong>
                {$safeName}
            </p>

            <p>
                <strong>Email:</strong>
                {$safeEmail}
            </p>

            <p>
                <strong>Subject:</strong>
                {$safeSubject}
            </p>

            <hr>

            <p>
                {$safeMessage}
            </p>
        ";


        $mail = new BoraMail();

        $response = $mail->send(
            'ileboratech@gmail.com',
            'Website Enquiry: ' . ($subject ?: 'New Message'),
            $body,
            $email
        );


        if (!$response['success']) {

            http_response_code(500);

            echo json_encode([
                'success' => false,
                'message' => 'We could not send your message right now.'
            ]);

            return;
        }


        echo json_encode([
            'success' => true,
            'message' => 'Thanks. Your message has been sent.'
        ]);
    }

    public function limit(){
        $rateFile = __DIR__ . '/../.logs/contact-rate.json';

        $rates = [];

        if (file_exists($rateFile)) {

            $rates = json_decode(
                file_get_contents($rateFile),
                true
            ) ?: [];
        }

        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $now = time();

        $rates[$ip] = array_filter(
            $rates[$ip] ?? [],
            fn ($timestamp) => $timestamp > $now - 3600
        );

        if (count($rates[$ip]) >= 5) {

            http_response_code(429);

            echo json_encode([
                'success' => false,
                'message' => 'Too many requests. Please try again later.'
            ]);

            return;
        }

        $rates[$ip][] = $now;

        file_put_contents(
            $rateFile,
            json_encode($rates),
            LOCK_EX
        );
    }
    // public function submitContactO()
    // {
    //     header('Content-Type: application/json');

    //     $name = trim($_POST['name'] ?? '');
    //     $email = trim($_POST['email'] ?? '');
    //     $subject = trim($_POST['subject'] ?? '');
    //     $message = trim($_POST['message'] ?? '');


    //     if ($name === '') {

    //         http_response_code(422);

    //         echo json_encode([
    //             'success' => false,
    //             'message' => 'Please enter your name.'
    //         ]);

    //         return;
    //     }


    //     if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

    //         http_response_code(422);

    //         echo json_encode([
    //             'success' => false,
    //             'message' => 'Please enter a valid email address.'
    //         ]);

    //         return;
    //     }


    //     if ($message === '') {

    //         http_response_code(422);

    //         echo json_encode([
    //             'success' => false,
    //             'message' => 'Please tell us a little about your project.'
    //         ]);

    //         return;
    //     }


    //     // send message
    //     if (!$name || !$email || !$message) {

    //         http_response_code(422);
    
    //         echo json_encode([
    //             'success' => false,
    //             'message' => 'Please complete the required fields.'
    //         ]);
    
    //         return;
    //     }
    
    //     $mail = new BoraMail();
    
    //     $body = "
    //         <h2>New Ilebora Website Enquiry</h2>
    
    //         <p><strong>Name:</strong> {$name}</p>
    //         <p><strong>Email:</strong> {$email}</p>
    //         <p><strong>Subject:</strong> {$subject}</p>
    
    //         <hr>
    
    //         <p>
    //             " . nl2br(htmlspecialchars($message)) . "
    //         </p>
    //     ";
    
    //     $response = $mail->send(
    //         'ileboratech@gmail.com',
    //         'Website Enquiry: ' . ($subject ?: 'New Message'),
    //         $body,
    //         $email
    //     );
    
    //     header('Content-Type: application/json');
    
    //     echo json_encode([
    //         'success' => $response['success'],
    //         'message' => $response['success']
    //             ? 'Thanks. Your message has been sent.'
    //             : 'We could not send your message right now.'
    //     ]);

    // }

    public function privacy()
    {
        $this->render('privacy.twig', [
            'page' => 'privacy',
            'title' => 'Privacy Policy Us | Ilebora Technologies',
        ]);
    }


    public function terms()
    {
        $this->render('terms.twig', [
            'page' => 'terms',
            'title' => 'Terms and Conditions | Ilebora Technologies',
        ]);
    }

    public function join()
    {
        $this->render('join.twig', [
            'page' => 'join',
            'title' => 'Join Us | Ilebora Technologies',
        ]);
    }

    public function offline()
    {
        $this->render('offline.twig', [
            'page'  => 'offline',
            'title' => 'Offline | Ilebora Technologies',
        ]);
    }

    //
    public function manifest()
    {
        $version = APP_VERSION;

        header('Content-Type: application/manifest+json');

        echo json_encode([
            'name' => 'Ilebora Technologies',
            'short_name' => 'Ilebora',
            'description' => 'Technology with purpose. Digital systems, platforms and infrastructure built for people.',
            'start_url' => './',
            'scope' => './',
            'display' => 'standalone',
            'background_color' => '#0b0d0f',
            'theme_color' => '#0b0d0f',
            'orientation' => 'portrait-primary',

            'icons' => [
                [
                    'src' => "assets/libs/ilebora/{$version}/images/icon-192.png",
                    'sizes' => '192x192',
                    'type' => 'image/png',
                ],
                [
                    'src' => "assets/libs/ilebora/{$version}/images/icon-512.png",
                    'sizes' => '512x512',
                    'type' => 'image/png',
                ],
            ],
        ], JSON_UNESCAPED_SLASHES);
    }

    public function serviceWorker()
    {
        $version = APP_VERSION;

        header('Content-Type: application/javascript');

        echo "
    const CACHE_NAME = 'ilebora-landing-{$version}';

    const APP_SHELL = [
        './',
        './about',
        './solutions',
        './impact',
        './join',
        './contact',
        './privacy',
        './terms',
        './offline',

        './assets/libs/ilebora/{$version}/css/style',
        './assets/libs/ilebora/{$version}/js/script',

        './assets/libs/ilebora/{$version}/images/icon.png',
        './assets/libs/ilebora/{$version}/images/icon_wht.png',
        './assets/libs/ilebora/{$version}/images/icon-192.png',
        './assets/libs/ilebora/{$version}/images/icon-512.png'
    ];

    self.addEventListener('install', event => {

        event.waitUntil(
            caches
                .open(CACHE_NAME)
                .then(cache => cache.addAll(APP_SHELL))
        );

        self.skipWaiting();
    });

    self.addEventListener('activate', event => {

        event.waitUntil(
            caches.keys().then(keys =>

                Promise.all(
                    keys
                        .filter(key => key !== CACHE_NAME)
                        .map(key => caches.delete(key))
                )

            )
        );

        self.clients.claim();
    });

    self.addEventListener('fetch', event => {

        if (event.request.method !== 'GET') {
            return;
        }

        event.respondWith(

            fetch(event.request)
                .then(response => {

                    const copy = response.clone();

                    caches
                        .open(CACHE_NAME)
                        .then(cache => {
                            cache.put(event.request, copy);
                        });

                    return response;

                })
                .catch(() =>
                    caches.match(event.request)
                )

        );

    });
    ";
    }
}