<?php

use Symfony\Component\Mailer\Mailer;
use Symfony\Component\Mailer\Transport;
use Symfony\Component\Mime\Email;

class MailComponent extends Component
{

    private $from = '';
    private $to = '';
    private $subject = '';
    private $text = '';
    private $html = '';
    private $styles = '';
    private $templateHtml = '';
    public $Html;

    public function __construct()
    {
        $this->from = env('MAILER_FROM');
        $this->Html = new HtmlComponent();
    }

    public function sendNow()
    {
        $transport = Transport::fromDsn(env('MAILER_DSN'));

        // Créer l'objet Mailer avec le transport configuré
        $mailer = new Mailer($transport);

        // Créer un objet Email
        $email = (new Email())
            ->from($this->from)
            ->to($this->to)
            ->subject($this->subject)
            ->text($this->text)
            ->html($this->applyCssToHtml());

        // Envoyer l'e-mail
        $mailer->send($email);
    }

    // Sends the email once the page is delivered: the visitor does not wait for the mail server.
    // sendNow() when the page must know if the email left
    public function send(): void
    {
        register_shutdown_function(function () {
            // Saves the session now and releases it: the next page does not wait for this one
            if (session_status() === PHP_SESSION_ACTIVE) session_write_close();

            // Delivers the page and closes the connection (PHP-FPM, LiteSpeed)
            if (function_exists('fastcgi_finish_request')) {
                fastcgi_finish_request();
            } elseif (function_exists('litespeed_finish_request')) {
                litespeed_finish_request();
            }

            try {
                $this->sendNow();
            } catch (Throwable $error) {
                ErrorHandler::log($error); // the page is already delivered: the error can only be logged
            }
        });
    }

    public function applyCssToHtml()
    {

        // Créer un objet DOMDocument
        $dom = new DOMDocument('1.0', 'utf-8');
        // Charger le HTML dans le DOMDocument
        libxml_use_internal_errors(true);
        $dom->loadHTML($this->templateHtml, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();

        // Sélectionner tous les éléments ayant un attribut class
        $xpath = new DOMXPath($dom);
        $nodes = $xpath->query('//*[@class]');

        foreach ($nodes as $node) {
            // Récupérer les classes de l'élément
            $classes = explode(' ', $node->getAttribute('class'));

            // Remplacer chaque classe par le CSS correspondant dans $cssContent
            foreach ($classes as $class) {
                if (!empty($class)) {
                    $pattern = "/\.$class\s*\{([^}]+)\}/";
                    preg_match($pattern, $this->styles, $matches);

                    if (!empty($matches[1])) {
                        $node->setAttribute('style', $node->getAttribute('style') . ' ' . trim($matches[1]));
                    }
                }
            }
        }

        // Récupérer le HTML modifié
        $modifiedHtml = $dom->saveHTML();

        // Nettoyer le HTML (enlever les balises <html> et <body>)
        $modifiedHtml = preg_replace('/^<!DOCTYPE.+?>/', '', $modifiedHtml);
        $modifiedHtml = str_replace(['<html>', '</html>', '<body>', '</body>', '<head>', '</head>'], '', $modifiedHtml);

        return $modifiedHtml;
    }

    /**
     * Set the value of from
     */
    public function setFrom($from): self
    {
        $this->from = $from;

        return $this;
    }

    /**
     * Get the value of from
     */
    public function getFrom()
    {
        return $this->from;
    }


    /**
     * Set the value of to
     */
    public function setTo($to): self
    {
        $this->to = $to;

        return $this;
    }

    /**
     * Get the value of to
     */
    public function getTo()
    {
        return $this->to;
    }


    /**
     * Set the value of subject
     */
    public function setSubject($subject): self
    {
        $this->subject = $subject;

        return $this;
    }

    /**
     * Get the value of subject
     */
    public function getSubject()
    {
        return $this->subject;
    }


    /**
     * Set the value of text
     */
    public function setText($text): self
    {
        $this->text = $text;

        return $this;
    }

    /**
     * Get the value of text
     */
    public function getText()
    {
        return $this->text;
    }

    /**
     * Get the value of html
     */
    public function getHtml()
    {
        return $this->html;
    }

    /**
     * Set the value of html
     */
    public function setHtml($html): self
    {
        $this->html = $html;

        return $this;
    }

    /**
     * Get the value of templateHtml
     */
    public function getTemplateHtml()
    {
        return $this->templateHtml;
    }

    /**
     * Set the value of templateHtml
     */
    public function setTemplateHtml($templateHtml, $data = [], ?string $module = null): self
    {
        ob_start();
        extract($data);
        include Modules::viewFile($module, $templateHtml);
        $this->templateHtml = ob_get_clean();

        return $this;
    }

    /**
     * Get the value of style
     */
    public function getStyles()
    {
        return $this->styles;
    }

    /**
     * Set the value of style
     */
    public function setStyles(array $styles): self
    {
        $cssContent = '<style>';
        foreach ($styles as $style) {
            $cssContent .= file_get_contents(STYLE_DIR . $style) . "\n";
        }
        $cssContent .= '</style>';
        $this->styles = $cssContent;

        return $this;
    }
}
