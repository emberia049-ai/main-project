<?php

namespace Tests\Isolated;

use App\Exceptions\StockUnavailable;
use App\Models\Cart;
use App\Services\CheckoutStock;
use Illuminate\Config\Repository;
use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Application;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Facade;
use PHPUnit\Framework\TestCase;

class CheckoutStockTest extends TestCase
{
    private Application $app;
    private Capsule $db;
    private CheckoutStock $stock;

    protected function setUp(): void
    {
        $this->app = new Application(dirname(__DIR__, 2)); $this->app->instance('config', new Repository());
        Facade::clearResolvedInstances(); Facade::setFacadeApplication($this->app);
        $this->db = new Capsule($this->app); $this->db->addConnection(['driver'=>'sqlite','database'=>':memory:','prefix'=>'']);
        $this->db->setEventDispatcher(new \Illuminate\Events\Dispatcher($this->app)); $this->db->bootEloquent();
        $this->app->instance('db', $this->db->getDatabaseManager());
        $s=$this->db->getConnection()->getSchemaBuilder();
        $s->create('products', function(Blueprint $t){$t->increments('id');$t->string('name');$t->integer('digital')->default(0);$t->timestamps();});
        $s->create('product_stocks', function(Blueprint $t){$t->increments('id');$t->integer('product_id');$t->string('variant');$t->integer('qty');$t->timestamps();});
        $s->create('order_markers', function(Blueprint $t){$t->increments('id');});
        $this->table('products')->insert([['id'=>1,'name'=>'One','digital'=>0],['id'=>2,'name'=>'Two','digital'=>0],['id'=>3,'name'=>'Digital','digital'=>1]]);
        $this->table('product_stocks')->insert([['id'=>11,'product_id'=>1,'variant'=>'A','qty'=>1],['id'=>22,'product_id'=>2,'variant'=>'B','qty'=>2]]);
        $this->stock=new CheckoutStock();
    }

    protected function tearDown(): void
    {
        Model::clearBootedModels(); Model::unsetConnectionResolver(); Model::unsetEventDispatcher(); $this->db->getDatabaseManager()->purge();
        Facade::clearResolvedInstances(); Facade::setFacadeApplication(null); $this->app->flush(); Application::setInstance(null);
    }

    public function testAllGroupsValidateBeforeAnyDecrement(): void
    {
        try { $this->stock->reserve($this->carts([[1,'A',1],[2,'B',3]])); self::fail('Short group accepted.'); }
        catch (StockUnavailable $e) { self::assertStringContainsString('Two', $e->getMessage()); }
        self::assertSame([1,2], $this->table('product_stocks')->orderBy('id')->pluck('qty')->map(fn($v)=>(int)$v)->all());
    }

    public function testDuplicateLinesAggregateAndDigitalLinesDoNotConsumeStock(): void
    {
        try { $this->stock->reserve($this->carts([[2,'B',1],[2,'B',2]])); self::fail('Aggregated shortage accepted.'); }
        catch (StockUnavailable $e) { self::assertSame(2, (int)$this->table('product_stocks')->where('id',22)->value('qty')); }
        $this->stock->reserve($this->carts([[2,'B',2],[3,'',50]]));
        self::assertSame(0, (int)$this->table('product_stocks')->where('id',22)->value('qty'));
    }

    public function testAmbiguousDuplicateVariantRowsFailClosedWithoutDecrement(): void
    {
        $this->table('product_stocks')->insert(['id'=>12,'product_id'=>1,'variant'=>'A','qty'=>8]);
        try {
            $this->stock->reserve($this->carts([[1,'A',1]]));
            self::fail('Ambiguous variant stock was accepted.');
        } catch (StockUnavailable $e) {
            self::assertStringContainsString('One', $e->getMessage());
        }
        self::assertSame([1,8], $this->table('product_stocks')->whereIn('id',[11,12])->orderBy('id')->pluck('qty')->map(fn($v)=>(int)$v)->all());
    }

    public function testOuterCheckoutFailureRollsBackReservationAndOrderWrites(): void
    {
        try {
            $this->db->getConnection()->transaction(function(){
                $this->stock->reserve($this->carts([[1,'A',1]]));
                $this->table('order_markers')->insert(['id'=>1]);
                throw new \RuntimeException('later group/order failure');
            });
            self::fail('Failure did not escape.');
        } catch (\RuntimeException $e) { self::assertSame('later group/order failure',$e->getMessage()); }
        self::assertSame(1,(int)$this->table('product_stocks')->where('id',11)->value('qty'));
        self::assertSame(0,$this->table('order_markers')->count());
    }

    public function testControllersUseSharedTransactionAndWebPreservesCartOnFailure(): void
    {
        $web=file_get_contents(dirname(__DIR__,2).'/app/Http/Controllers/OrderController.php');
        $api=file_get_contents(dirname(__DIR__,2).'/app/Http/Controllers/Api/V2/OrderController.php');
        $checkout=file_get_contents(dirname(__DIR__,2).'/app/Http/Controllers/CheckoutController.php');
        self::assertStringContainsString('DB::transaction', $web); self::assertStringContainsString('CheckoutStock::class', $web);
        self::assertStringContainsString('DB::transaction', $api); self::assertStringContainsString('CheckoutStock::class', $api);
        self::assertStringNotContainsString('$product_stock->qty -=', $web.$api);
        self::assertStringContainsString('if ($stored !== true)', $checkout);
        self::assertStringContainsString("Cart::where('user_id', Auth::user()->id)->active()->delete();", $web);
        $finalize = substr($checkout, strpos($checkout, 'public function finalizeOrderCheckout'), strpos($checkout, 'public function order_confirmed') - strpos($checkout, 'public function finalizeOrderCheckout'));
        self::assertStringNotContainsString("Cart::where('user_id', \$user_id)->delete();", $finalize);
    }

    private function carts(array $rows): Collection
    {
        return collect(array_map(function($row){$cart=new Cart();$cart->product_id=$row[0];$cart->variation=$row[1];$cart->quantity=$row[2];return $cart;},$rows));
    }
    private function table(string $name){return $this->db->getConnection()->table($name);}
}
