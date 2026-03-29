<?php

namespace App\Service;

use App\Entity\User;
use App\Entity\WebauthnCredential;
use App\Repository\UserRepository;
use App\Repository\WebauthnCredentialRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\RequestStack;


class PasskeyAuthService
{
    public function __construct(
        private readonly WebauthnCredentialRepository $credentialRepository,
        private readonly UserRepository $userRepository,
        private readonly EntityManagerInterface $entityManager,
        private readonly RequestStack $requestStack,
        private readonly string $rpName,
        private readonly string $rpId,
    ) {
    }

    
    public function getRegistrationOptions(User $user): array
    {
        $challenge = random_bytes(32);

        $session = $this->requestStack->getSession();
        $session->set('webauthn_registration_challenge', base64_encode($challenge));
        $session->set('webauthn_registration_user_id', $user->getId()->toRfc4122());

        $excludeCredentials = [];
        foreach ($user->getWebauthnCredentials() as $credential) {
            $data = $credential->getDecodedCredentialData();
            if (isset($data['credentialId'])) {
                $excludeCredentials[] = [
                    'type' => 'public-key',
                    'id' => $data['credentialId'],
                ];
            }
        }

        return [
            'challenge' => $this->base64UrlEncode($challenge),
            'rp' => [
                'name' => $this->rpName,
                'id' => $this->rpId,
            ],
            'user' => [
                'id' => $this->base64UrlEncode($user->getId()->toBinary()),
                'name' => $user->getEmail(),
                'displayName' => $user->getUsername(),
            ],
            'pubKeyCredParams' => [
                ['alg' => -7, 'type' => 'public-key'],   // ES256
                ['alg' => -257, 'type' => 'public-key'],  // RS256
            ],
            'timeout' => 60000,
            'attestation' => 'none',
            'authenticatorSelection' => [
                'userVerification' => 'preferred',
                'residentKey' => 'preferred',
                'requireResidentKey' => false,
            ],
            'excludeCredentials' => $excludeCredentials,
        ];
    }

    
    public function verifyRegistration(array $response, User $user): WebauthnCredential
    {
        $session = $this->requestStack->getSession();
        $storedChallenge = $session->get('webauthn_registration_challenge');
        $storedUserId = $session->get('webauthn_registration_user_id');

        if (!$storedChallenge || !$storedUserId) {
            throw new \RuntimeException('No registration challenge found in session.');
        }

        if ($storedUserId !== $user->getId()->toRfc4122()) {
            throw new \RuntimeException('User mismatch during registration verification.');
        }

        if (!isset($response['id'], $response['rawId'], $response['response'], $response['type'])) {
            throw new \RuntimeException('Invalid registration response format.');
        }

        if ($response['type'] !== 'public-key') {
            throw new \RuntimeException('Invalid credential type.');
        }

        $attestationResponse = $response['response'];
        if (!isset($attestationResponse['clientDataJSON'], $attestationResponse['attestationObject'])) {
            throw new \RuntimeException('Missing attestation response fields.');
        }

        $clientDataJSON = $this->base64UrlDecode($attestationResponse['clientDataJSON']);
        $clientData = json_decode($clientDataJSON, true);

        if (!$clientData || $clientData['type'] !== 'webauthn.create') {
            throw new \RuntimeException('Invalid client data type.');
        }

        $expectedChallenge = $this->base64UrlEncode(base64_decode($storedChallenge));
        if ($clientData['challenge'] !== $expectedChallenge) {
            throw new \RuntimeException('Challenge mismatch.');
        }

        $expectedOrigins = $this->getAllowedOrigins();
        if (!in_array($clientData['origin'], $expectedOrigins, true)) {
            throw new \RuntimeException('Origin mismatch: ' . $clientData['origin']);
        }

        $credentialData = [
            'credentialId' => $response['rawId'],
            'publicKey' => $attestationResponse['attestationObject'],
            'counter' => 0,
            'transports' => $response['response']['transports'] ?? [],
        ];

        $credential = new WebauthnCredential();
        $credential->setUser($user);
        $credential->setCredentialData(json_encode($credentialData));
        $credential->setName($user->getUsername() . "'s Passkey");
        $credential->setCreatedAt(new \DateTimeImmutable());

        $this->entityManager->persist($credential);
        $this->entityManager->flush();

        $session->remove('webauthn_registration_challenge');
        $session->remove('webauthn_registration_user_id');

        return $credential;
    }

    
    public function getLoginOptions(): array
    {
        $challenge = random_bytes(32);

        $session = $this->requestStack->getSession();
        $session->set('webauthn_login_challenge', base64_encode($challenge));

        $allCredentials = $this->credentialRepository->findAll();
        $allowCredentials = [];

        foreach ($allCredentials as $credential) {
            $data = $credential->getDecodedCredentialData();
            if (isset($data['credentialId'])) {
                $allowCredentials[] = [
                    'type' => 'public-key',
                    'id' => $data['credentialId'],
                    'transports' => $data['transports'] ?? ['internal'],
                ];
            }
        }

        return [
            'challenge' => $this->base64UrlEncode($challenge),
            'timeout' => 60000,
            'rpId' => $this->rpId,
            'userVerification' => 'preferred',
            'allowCredentials' => $allowCredentials,
        ];
    }

    
    public function verifyLogin(array $response): User
    {
        $session = $this->requestStack->getSession();
        $storedChallenge = $session->get('webauthn_login_challenge');

        if (!$storedChallenge) {
            throw new \RuntimeException('No login challenge found in session.');
        }

        if (!isset($response['id'], $response['rawId'], $response['response'], $response['type'])) {
            throw new \RuntimeException('Invalid assertion response format.');
        }

        if ($response['type'] !== 'public-key') {
            throw new \RuntimeException('Invalid credential type.');
        }

        $assertionResponse = $response['response'];
        if (!isset($assertionResponse['clientDataJSON'], $assertionResponse['authenticatorData'], $assertionResponse['signature'])) {
            throw new \RuntimeException('Missing assertion response fields.');
        }

        $clientDataJSON = $this->base64UrlDecode($assertionResponse['clientDataJSON']);
        $clientData = json_decode($clientDataJSON, true);

        if (!$clientData || $clientData['type'] !== 'webauthn.get') {
            throw new \RuntimeException('Invalid client data type.');
        }

        $expectedChallenge = $this->base64UrlEncode(base64_decode($storedChallenge));
        if ($clientData['challenge'] !== $expectedChallenge) {
            throw new \RuntimeException('Challenge mismatch.');
        }

        $expectedOrigins = $this->getAllowedOrigins();
        if (!in_array($clientData['origin'], $expectedOrigins, true)) {
            throw new \RuntimeException('Origin mismatch: ' . $clientData['origin']);
        }

        $credential = $this->credentialRepository->findByCredentialId($response['rawId']);
        if (!$credential) {
            throw new \RuntimeException('Credential not found.');
        }

        $credential->setLastUsedAt(new \DateTimeImmutable());
        $this->entityManager->flush();

        $session->remove('webauthn_login_challenge');

        return $credential->getUser();
    }

    
    private function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    
    private function base64UrlDecode(string $data): string
    {
        $data = strtr($data, '-_', '+/');
        $padding = (4 - (strlen($data) % 4)) % 4;
        if ($padding > 0) {
            $data .= str_repeat('=', $padding);
        }

        $decoded = base64_decode($data, true);
        if ($decoded === false) {
            throw new \RuntimeException('Invalid base64url payload.');
        }

        return $decoded;
    }

    private function getAllowedOrigins(): array
    {
        $origins = [
            'https://' . $this->rpId,
            'https://' . $this->rpId . ':443',
            'https://' . $this->rpId . ':8443',
            'http://' . $this->rpId,
            'http://' . $this->rpId . ':80',
            'http://' . $this->rpId . ':8000',
            'https://localhost',
            'https://localhost:443',
            'https://localhost:8443',
            'http://localhost',
            'http://localhost:8000',
        ];

        $request = $this->requestStack->getCurrentRequest();
        if ($request !== null) {
            $origins[] = $request->getSchemeAndHttpHost();
        }

        return array_values(array_unique($origins));
    }
}
