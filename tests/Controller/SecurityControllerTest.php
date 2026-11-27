<?php

/*
 * This file is part of the Symfony package.
 *
 * (c) Fabien Potencier <fabien@symfony.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace App\Tests\Controller;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Functional test for the login form.
 *
 * The email is the login identifier. It is encrypted with Queryable
 * Encryption, so this test proves that the driver can still find a user by
 * email through an equality query.
 */
final class SecurityControllerTest extends WebTestCase
{
    public function testLoginWithEmail(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/en/login');

        $this->assertResponseIsSuccessful();

        $client->submit($crawler->selectButton('Sign in')->form([
            '_username' => 'jane_admin@symfony.com',
            '_password' => 'kitten',
        ]));

        $this->assertResponseRedirects('http://localhost/en/admin/post/');
    }

    public function testLoginWithUsernameIsRejected(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/en/login');

        $client->submit($crawler->selectButton('Sign in')->form([
            '_username' => 'jane_admin',
            '_password' => 'kitten',
        ]));

        $this->assertResponseRedirects('http://localhost/en/login');
    }
}
