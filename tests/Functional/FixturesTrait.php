<?php

namespace App\Tests\Functional;

use App\Entity\Deaddrop;
use App\Entity\User;
use App\Enum\DeaddropSource;
use App\Enum\DeaddropStatus;
use App\Enum\DropType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

trait FixturesTrait
{
    public const string PASSWORD = 'correct-horse-battery-staple-42';

    private function em(): EntityManagerInterface
    {
        return static::getContainer()->get(EntityManagerInterface::class);
    }

    private function createUser(string $username = 'alice', ?string $email = null): User
    {
        $user = (new User())->setUsername($username)->setEmail($email ?? $username.'@example.test');
        $user->setPassword(static::getContainer()->get(UserPasswordHasherInterface::class)->hashPassword($user, self::PASSWORD));
        $this->em()->persist($user);
        $this->em()->flush();

        return $user;
    }

    private function createDeaddrop(float $latitude = 48.856613, float $longitude = 2.352222, string $name = 'Pont Neuf'): Deaddrop
    {
        $deaddrop = (new Deaddrop())
            ->setSource(DeaddropSource::DeaddropsCom)
            ->setExternalId(random_int(1, 1_000_000))
            ->setName($name)
            ->setType(DropType::Usb)
            ->setSizeMb(4096)
            ->setLatitude($latitude)
            ->setLongitude($longitude)
            ->setAddress('Secret street 1, Paris')
            ->setCountryCode('FR')
            ->setAbout('Third stone from the left.')
            ->setStatus(DeaddropStatus::Working);
        $this->em()->persist($deaddrop);
        $this->em()->flush();

        return $deaddrop;
    }
}
