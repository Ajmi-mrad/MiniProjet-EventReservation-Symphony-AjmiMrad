<?php

namespace App\Repository;

use App\Entity\User;
use App\Entity\WebauthnCredential;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;


class WebauthnCredentialRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, WebauthnCredential::class);
    }

    
    public function findByUser(User $user): array
    {
        return $this->createQueryBuilder('wc')
            ->andWhere('wc.user = :user')
            ->setParameter('user', $user)
            ->orderBy('wc.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    
    public function findByCredentialId(string $credentialId): ?WebauthnCredential
    {
        $all = $this->findAll();
        foreach ($all as $credential) {
            $data = $credential->getDecodedCredentialData();
            if (isset($data['credentialId']) && $data['credentialId'] === $credentialId) {
                return $credential;
            }
        }
        return null;
    }
}
