<?php

namespace App\Observers;
use App\Models\Category;
use Illuminate\Support\Facades\Log;
class CategoryObserver
{
   public function created(Category $category){
    // created event'inde rank artırma işlemi yapılmıyor,
    // çünkü saved event'inde zaten yapılıyor ve duplicate olmasın diye
    Category::where('count', '>=', $category['count'])
    ->where('id', '!=', $category['id'])
    ->where('customer_id', '=', $category['customer_id'])
    ->where('website_id', '=', $category['website_id'])
    ->where('parent_id', '=', $category['parent_id'])
    ->increment('count', 1);
   }

   public function saved(Category $category){
        // Yeni kayıt oluşturulduğunda işlem yapma - created event'inde zaten yapılıyor
        if($category->wasRecentlyCreated){
            // created event'inde zaten işlem yapıldığı için burada bir şey yapmıyoruz
            return;
        } else {
            // Sadece update işlemlerinde parent_id ve count değişikliklerini kontrol et
            $customerId = $category['customer_id'] ?? null;
            $websiteId = $category['website_id'] ?? null;

            // parent_id değiştiğinde
            if($category->isDirty('parent_id') && $customerId && $websiteId){
                $old_parent_id = $category->getOriginal('parent_id') ?? 0;
                $new_parent_id = $category['parent_id'] ?? 0;
                $old_count = $category->getOriginal('count') ?? 1;
                $new_count = $category['count'] ?? 1;

                // Eski parent'ta count > eski count olanları azalt
                Category::where('count', '>', $old_count)
                    ->where('id', '!=', $category['id'])
                    ->where('parent_id', '=', $old_parent_id)
                    ->where('customer_id', '=', $customerId)
                    ->where('website_id', '=', $websiteId)
                    ->decrement('count', 1);

                // Yeni parent'ta count >= yeni count olanları artır
                Category::where('count', '>=', $new_count)
                    ->where('id', '!=', $category['id'])
                    ->where('parent_id', '=', $new_parent_id)
                    ->where('customer_id', '=', $customerId)
                    ->where('website_id', '=', $websiteId)
                    ->increment('count', 1);
            }
            // count değiştiğinde (parent_id değişmediyse)
            else if($category->isDirty('count') && $customerId && $websiteId){
                $old_count = $category->getOriginal('count') ?? 1;
                $new_count = $category['count'] ?? 1;
                $parent_id = $category['parent_id'] ?? 0;

                if($new_count > $old_count){
                    // Count yukarı çıktı: old_count ile new_count arasındakileri aşağı kaydır
                    Category::where('id', '!=', $category['id'])
                        ->where('parent_id', '=', $parent_id)
                        ->where('customer_id', '=', $customerId)
                        ->where('website_id', '=', $websiteId)
                        ->where('count', '>', $old_count)
                        ->where('count', '<=', $new_count)
                        ->decrement('count', 1);
                } else if($new_count < $old_count){
                    // Count aşağı indi: new_count ile old_count arasındakileri yukarı kaydır
                    Category::where('id', '!=', $category['id'])
                        ->where('parent_id', '=', $parent_id)
                        ->where('customer_id', '=', $customerId)
                        ->where('website_id', '=', $websiteId)
                        ->where('count', '>=', $new_count)
                        ->where('count', '<', $old_count)
                        ->increment('count', 1);
                }
            }
        }

        // Slug değişikliği kontrolü
        if($category->isDirty('slug')){
            $originalSlug = $category->getOriginal('slug');
            if(!empty($originalSlug) && file_exists('files/categories/'.$originalSlug)){
                rename('files/categories/'.$originalSlug,'files/categories/'.$category['slug']);
            }
        }

        // Show değişikliği kontrolü
        if($category->isDirty('show')){
            $newShowValue = $category['show'];
            $parentId = $category['parent_id'] ?? 0;

            // Eğer show=1 yapıldıysa, tüm üst kategorileri de show=1 yap
            if($newShowValue == 1 && $parentId > 0){
                $this->updateParentShow($parentId);
            }

            // Recursive olarak tüm alt kategorileri güncelle
            $this->updateChildrenShow($category['id'], $newShowValue);
        }
   }

   /**
    * Recursive olarak tüm üst kategorilerin show değerini 1 yap
    * Observer'ı tetiklemeden direkt DB'ye yazar
    */
   private function updateParentShow($parentId){
       if($parentId > 0){
           $parent = Category::find($parentId);
           if($parent){
               // Üst kategoriyi show=1 yap (observer'ı tetiklemeden)
               Category::where('id', '=', $parentId)->update(['show' => 1]);

               // Üst kategorinin de parent'ı varsa recursive devam et
               if($parent->parent_id > 0){
                   $this->updateParentShow($parent->parent_id);
               }
           }
       }
   }

   /**
    * Recursive olarak tüm alt kategorilerin show değerini güncelle
    * Observer'ı tetiklemeden direkt DB'ye yazar
    */
   private function updateChildrenShow($parentId, $showValue){
       $children = Category::where('parent_id', '=', $parentId)->get();

       foreach($children as $child){
           // Observer'ı tetiklemeden direkt güncelle (sonsuz döngüyü önlemek için)
           Category::where('id', '=', $child->id)->update(['show' => $showValue]);

           // Recursive olarak alt kategorileri de güncelle
           $this->updateChildrenShow($child->id, $showValue);
       }
   }

   public function deleting(Category $category){
    $customerId = $category['customer_id'] ?? null;
    $websiteId = $category['website_id'] ?? null;
    $parentId = $category['parent_id'] ?? 0;
    $count = $category['count'] ?? 1;

    // Null değerlerle sorgu yapma - sadece geçerli değerler varsa işlem yap
    if ($customerId && $websiteId && $count) {
        Category::where('count', '>=', $count)
            ->where('id', '!=', $category['id'])
            ->where('customer_id', '=', $customerId)
            ->where('website_id', '=', $websiteId)
            ->where('parent_id', '=', $parentId)
            ->decrement('count', 1);
    }
   }
}
