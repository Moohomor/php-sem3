<template>
    <div v-if="article != null" class="alert alert-primary" role="alert"
         style="position:fixed; top:20px; right:20px; max-width:340px; padding:12px 16px;
                background:#fff; border:1px solid #3498db; border-radius:8px;
                box-shadow:0 4px 12px rgba(0,0,0,0.2); z-index:9999;">
        Добавлена новая статья
        <strong>
            <a :href="`/news/${article.id}`" style="color:#2c3e50;">{{ article.title }}</a>
        </strong>
    </div>
</template>

<script>
export default {
    data() {
        return { article: null };
    },
    created() {
        window.Echo.channel('news').listen('ArticleCreated', (payload) => {
            console.log('ArticleCreated', payload);
            this.article = payload;
        });
    },
};
</script>