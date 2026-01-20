<?php

namespace App\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\HttpClient\HttpClient;
use Faker\Factory;

#[AsCommand(
    name: 'app:cfonb:generate',
    description: 'Générateur de fichiers CFONB 120',
)]
class GenerateCfonbCommand extends Command
{
    private const RECORD_LENGTH = 120;

    protected function configure(): void
    {
        $this
            ->addOption('output', 'o', InputOption::VALUE_REQUIRED, 'Fichier de sortie', 'test_banque.cfonb')
            ->addOption('balance', null, InputOption::VALUE_REQUIRED, 'Solde initial en centimes (REQUIS)')
            ->addOption('target-balance', null, InputOption::VALUE_OPTIONAL, 'Solde final forcé')
            ->addOption('iban', null, InputOption::VALUE_REQUIRED, 'IBAN pour extraction auto', 'FR7630006000011234567890189')
            ->addOption('count', 'n', InputOption::VALUE_REQUIRED, 'Nombre d\'opérations', 10)
            ->addOption('start-date', null, InputOption::VALUE_REQUIRED, 'Date début (DDMMYY)', '010126')
            ->addOption('end-date', null, InputOption::VALUE_REQUIRED, 'Date fin (DDMMYY)', '190126')
            ->addOption('stress-test', null, InputOption::VALUE_NONE, 'Maximiser les lignes 05')
            ->addOption('validate', null, InputOption::VALUE_NONE, 'Envoyer à l\'API Fulll');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $faker = Factory::create('fr_FR');

        if (!$input->getOption('balance')) {
            $io->error('L\'option --balance est obligatoire.');
            return Command::FAILURE;
        }

        $balance = (int) $input->getOption('balance');
        $targetBalance = $input->getOption('target-balance') !== null ? (int) $input->getOption('target-balance') : null;
        [$bank, $branch, $acc] = $this->parseIban($input->getOption('iban'));
        
        $startDate = \DateTimeImmutable::createFromFormat('dmy', $input->getOption('start-date'));
        $endDate = \DateTimeImmutable::createFromFormat('dmy', $input->getOption('end-date'));
        $count = (int) $input->getOption('count');

        $content = $this->generateContent($faker, $count, $bank, $branch, $acc, $balance, $targetBalance, $startDate, $endDate, $input->getOption('stress-test'));

        file_put_contents($input->getOption('output'), $content);

        $io->success(sprintf('Fichier généré : %s (%d octets)', $input->getOption('output'), strlen($content)));

        if ($input->getOption('validate')) {
            $this->validateApi($input->getOption('output'), $io);
        }

        return Command::SUCCESS;
    }

    private function generateContent($faker, $count, $bank, $branch, $acc, $balance, $targetBalance, $startDate, $endDate, $stressTest): string
    {
        $currentBalance = $balance;
        $dMain = $endDate->format('dmy');
        $dVal = $startDate->format('dmy');
        $b = str_pad($bank, 5, '0', STR_PAD_LEFT);
        $g = str_pad($branch, 5, '0', STR_PAD_LEFT);
        $a = str_pad(strtoupper($acc), 11, '0', STR_PAD_LEFT);

        $buffer = "";

        // 01 : Header
        $prefix01 = "01{$b}    {$g}EUR2 {$a}  {$dMain}";
        $buffer .= str_pad($prefix01, 88) . $this->encodeAmount($balance) . $dVal . $dMain . str_repeat(' ', 4);

        for ($i = 0; $i < $count; $i++) {
            $opDate = $startDate->modify('+' . random_int(0, $endDate->diff($startDate)->days) . ' days')->format('dmy');
            $name = $this->cleanText($faker->name);
            $ref = (string) random_int(1000000, 9999999);

            if ($targetBalance !== null && $i === ($count - 1)) {
                $amt = $targetBalance - $currentBalance;
            } else {
                $amt = random_int(100, 50000) * (random_int(0, 10) > 6 ? -1 : 1);
            }
            $currentBalance += $amt;

            // 04 : Transaction
            $prefix04 = "04{$b}9305{$g}EUR2 {$a}18{$opDate}";
            $line04 = $prefix04 . "  " . $opDate . str_pad(substr($name, 0, 31), 31) . " " . str_pad($ref, 7, ' ', STR_PAD_LEFT) . " " . $this->encodeAmount($amt);
            $buffer .= str_pad($line04, 120);

            // 05 : Complément
            $compText = $stressTest ? str_pad("STRESS_TEST_" . str_repeat('X', 60), 72) : str_pad("LIB{$ref} {$name} COMPLEMENT INFO", 72);
            $line05 = "05{$b}9305{$g}EUR2 {$a}18{$opDate}     001" . substr($compText, 0, 72);
            $buffer .= str_pad($line05, 120);
        }

        // 07 : Footer
        $prefix07 = "07{$b}    {$g}EUR2 {$a}  {$dMain}";
        $buffer .= str_pad($prefix07, 88) . $this->encodeAmount($currentBalance) . $dVal . $dMain . str_repeat(' ', 4);

        return $buffer;
    }

    private function encodeAmount(int $amount, int $length = 16): string
    {
        $abs = str_pad((string) abs($amount), $length, '0', STR_PAD_LEFT);
        $lastDigit = substr($abs, -1);
        $mapping = $amount >= 0 
            ? ['0'=>'{','1'=>'A','2'=>'B','3'=>'C','4'=>'D','5'=>'E','6'=>'F','7'=>'G','8'=>'H','9'=>'I']
            : ['0'=>'}','1'=>'J','2'=>'K','3'=>'L','4'=>'M','5'=>'N','6'=>'O','7'=>'P','8'=>'Q','9'=>'R'];
        
        return substr($abs, 0, -1) . $mapping[$lastDigit];
    }

    private function cleanText(string $text): string
    {
        $text = transliterator_transliterate('Any-Latin; Latin-ASCII; Upper()', $text);
        return preg_replace('/[^A-Z0-9 ]/', '', $text);
    }

    private function parseIban(string $iban): array
    {
        $iban = str_replace(' ', '', strtoupper($iban));
        return [substr($iban, 4, 5), substr($iban, 9, 5), substr($iban, 14, 11)];
    }

    private function validateApi(string $filePath, SymfonyStyle $io): void
    {
        $client = HttpClient::create();
        try {
            // Insert your endpoint & API settings here in case you need to test the HTTP requests directly from terminal
            $response = $client->request('POST', 'https://link/to/your/testing/api/cfonb120s.json', [
                'body' => fopen($filePath, 'r'),
            ]);
            $io->note('Réponse API : ' . $response->getContent(false));
        } catch (\Exception $e) {
            $io->error('Erreur API : ' . $e->getMessage());
        }
    }
}