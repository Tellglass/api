<?php

namespace App\Libraries;

/**
 * Keyword language/category heuristics ported from the Sting9 Go processor.
 */
class Processor
{
    /**
     * @param list<string> $urls
     * @return array{language: string, category: string, urls: list<string>}
     */
    public function process(string $content, array $urls = []): array
    {
        return [
            'language' => $this->detectLanguage($content),
            'category' => $this->classifyMessage($content),
            'urls'     => $urls,
        ];
    }

    public function detectLanguage(string $content): string
    {
        $content = strtolower($content);

        $english = $this->countMatches($content, ['the', 'and', 'you', 'your', 'account', 'click', 'verify', 'update', 'login', 'password', 'has', 'been', 'this', 'that', 'have', 'need', 'urgent', 'please', 'from', 'with']);
        $spanish = $this->countMatches($content, ['su cuenta', 'haga clic', 'contraseña', 'verificar', 'español', 'por favor', 'usted', 'correo', 'hola', 'este', 'mensaje']);
        $french  = $this->countMatches($content, ['vous', 'votre', 'compte', 'cliquez', 'connexion', 'français', 'bonjour', 'ceci']);
        $german  = $this->countMatches($content, ['ihr', 'konto', 'klicken', 'sie', 'deutsch', 'dies', 'hallo']);

        if (preg_match('/[^\x00-\x7F]/u', $content) === 1 && preg_match('/[\x{0400}-\x{04FF}\x{0600}-\x{06FF}\x{4E00}-\x{9FFF}]/u', $content) === 1) {
            return 'other';
        }

        $max  = $english;
        $lang = 'en';
        if ($spanish > $max) {
            $max  = $spanish;
            $lang = 'es';
        }
        if ($french > $max) {
            $max  = $french;
            $lang = 'fr';
        }
        if ($german > $max) {
            $max  = $german;
            $lang = 'de';
        }

        return $max < 1 ? 'unknown' : $lang;
    }

    public function classifyMessage(string $content): string
    {
        $content = strtolower($content);

        $scores = [
            'phishing'         => $this->countMatches($content, ['verify your account', 'confirm your identity', 'suspend', 'suspended', 'unusual activity', 'click here immediately', 'update your payment', 'verify your information', 'security alert', 'urgent action required', 'account will be closed', 'confirm', 'verify', 'identity', 'prize', 'winner', "you've won", 'congratulations']),
            'bec'              => $this->countMatches($content, ['wire transfer', 'invoice attached', 'payment urgent', 'ceo', 'executive', 'confidential', 'vendor payment', 'change bank details', 'update payment information']),
            'smishing'         => $this->countMatches($content, ['package delivery', 'delivery failed', 'click to track', 'text back', 'reply stop', 'free gift', "you've won", 'claim your', 'subscription']),
            'tech_support_scam'=> $this->countMatches($content, ['microsoft', 'apple support', 'virus detected', 'computer infected', 'call this number', 'tech support', 'refund', 'subscription renewal']),
            'romance_scam'     => $this->countMatches($content, ['fell in love', 'meet in person', 'need money', 'western union', 'moneygram', 'gift card', 'lonely']),
        ];

        arsort($scores);
        $category = array_key_first($scores);
        $max      = $scores[$category] ?? 0;

        return $max === 0 ? 'spam' : $category;
    }

    /**
     * @param list<string> $needles
     */
    private function countMatches(string $content, array $needles): int
    {
        $count = 0;
        foreach ($needles as $needle) {
            if (str_contains($content, strtolower($needle))) {
                $count++;
            }
        }

        return $count;
    }
}
