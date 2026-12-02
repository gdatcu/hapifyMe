import React, { useState, useEffect, useCallback } from 'react';
import {
  View,
  Text,
  TextInput,
  FlatList,
  ScrollView,
  StyleSheet,
  ActivityIndicator,
  RefreshControl,
  TouchableOpacity,
  Image,
  Alert,
} from 'react-native';
import { Ionicons } from '@expo/vector-icons';
import * as ImagePicker from 'expo-image-picker';
import { Post } from '../types';
import { colors } from '../theme/colors';
import { api, getFullImageUrl } from '../services/api';
import { useAuth } from '../context/AuthContext';
import { PostCard } from '../components/PostCard';

const EMOJI_LIST = [
  '😀', '😂', '😍', '🔥', '🎉', '👍', '🙌', '😎',
  '❤️', '✨', '👏', '🚀', '💯', '😊', '🤔', '🥳',
  '💪', '🙏', '💡', '🌟', '🎯', '👌', '🤩', '☕',
  '🍕', '🏆', '🎵', '⚡', '🌈', '💬', '👀', '🤝'
];

export const FeedScreen = ({ navigation }: any) => {
  const { user } = useAuth();

  const [posts, setPosts] = useState<Post[]>([]);
  const [page, setPage] = useState(1);
  const [isLoading, setIsLoading] = useState(true);
  const [isRefreshing, setIsRefreshing] = useState(false);
  const [hasMore, setHasMore] = useState(true);

  // Trending tags state
  const [trends, setTrends] = useState<{ word: string; count: number }[]>([]);
  const [selectedTag, setSelectedTag] = useState<string | null>(null);

  // Embedded Composer state
  const [composerText, setComposerText] = useState('');
  const [selectedImage, setSelectedImage] = useState<string | null>(null);
  const [isPosting, setIsPosting] = useState(false);
  const [showEmojiPicker, setShowEmojiPicker] = useState(false);
  const [showPoll, setShowPoll] = useState(false);
  const [pollQuestion, setPollQuestion] = useState('');
  const [pollOptions, setPollOptions] = useState(['', '']);

  const fetchTrends = async () => {
    try {
      const res = await api.get('/trends');
      if (res.data?.success && res.data?.data) {
        setTrends(res.data.data);
      }
    } catch (e) {
      // silent fallback
    }
  };

  const fetchPosts = async (targetPage = 1, shouldRefresh = false, tag: string | null = selectedTag) => {
    try {
      let endpoint = `/posts?page=${targetPage}&limit=10`;
      if (tag) {
        endpoint = `/hashtags/${encodeURIComponent(tag)}?page=${targetPage}&limit=10`;
      }

      const res = await api.get(endpoint);
      if (res.data?.success) {
        const newPosts: Post[] = res.data.data;
        if (shouldRefresh || targetPage === 1) {
          setPosts(newPosts);
        } else {
          setPosts(prev => [...prev, ...newPosts]);
        }
        setHasMore(newPosts.length === 10);
        setPage(targetPage);
      }
    } catch (e) {
      console.warn('Error loading posts:', e);
    } finally {
      setIsLoading(false);
      setIsRefreshing(false);
    }
  };

  useEffect(() => {
    fetchTrends();
    fetchPosts(1);
  }, []);

  const handleSelectTag = (tag: string | null) => {
    setSelectedTag(tag);
    setIsLoading(true);
    fetchPosts(1, true, tag);
  };

  const handleRefresh = useCallback(() => {
    setIsRefreshing(true);
    fetchTrends();
    fetchPosts(1, true, selectedTag);
  }, [selectedTag]);

  const handleLoadMore = () => {
    if (!isLoading && hasMore) {
      fetchPosts(page + 1, false, selectedTag);
    }
  };

  const pickImage = async () => {
    const perm = await ImagePicker.requestMediaLibraryPermissionsAsync();
    if (!perm.granted) {
      Alert.alert('Permission Required', 'Photo access permission is required.');
      return;
    }

    const result = await ImagePicker.launchImageLibraryAsync({
      mediaTypes: ['images'],
      allowsEditing: true,
      quality: 0.7,
      base64: true,
    });

    if (!result.canceled && result.assets && result.assets[0]) {
      const asset = result.assets[0];
      if (asset.base64) {
        const fullBase64 = asset.base64.startsWith('data:')
          ? asset.base64
          : `data:image/jpeg;base64,${asset.base64}`;
        setSelectedImage(fullBase64);
      } else {
        setSelectedImage(asset.uri);
      }
    }
  };

  const handlePublishPost = async () => {
    if (!composerText.trim() && !selectedImage) {
      Alert.alert('Empty Post', 'Please write something or attach a photo before posting.');
      return;
    }

    setIsPosting(true);
    try {
      let uploadedUrl: string | null = null;

      // 1. If image is selected, upload via media endpoint first for reliability
      if (selectedImage) {
        try {
          const uploadRes = await api.post('/upload/media', {
            base64: selectedImage,
          });
          if (uploadRes.data?.success && uploadRes.data?.data?.url) {
            uploadedUrl = uploadRes.data.data.url;
          }
        } catch (uploadErr) {
          console.warn('Upload endpoint fallback:', uploadErr);
        }
      }

      // 2. Submit post
      const payload: any = {
        body: composerText.trim(),
      };

      if (uploadedUrl) {
        payload.image_url = uploadedUrl;
      }
      if (selectedImage) {
        payload.image_base64 = selectedImage;
      }

      if (showPoll && pollQuestion.trim()) {
        const cleanOptions = pollOptions.map(o => o.trim()).filter(o => o.length > 0);
        if (cleanOptions.length >= 2) {
          payload.poll = {
            question: pollQuestion.trim(),
            options: cleanOptions,
          };
        }
      }

      const res = await api.post('/posts', payload);
      if (res.data?.success) {
        setComposerText('');
        setSelectedImage(null);
        setShowEmojiPicker(false);
        setShowPoll(false);
        setPollQuestion('');
        setPollOptions(['', '']);
        fetchPosts(1, true);
        fetchTrends();
        Alert.alert('Success', 'Your post was published!');
      } else {
        Alert.alert('Error', res.data?.message || 'Failed to publish post');
      }
    } catch (e: any) {
      Alert.alert('Error', e.response?.data?.message || e.message || 'Post failed');
    } finally {
      setIsPosting(false);
    }
  };

  const renderComposer = () => (
    <View style={styles.composerCard}>
      <View style={styles.composerHeader}>
        <Image
          source={{ uri: getFullImageUrl(user?.profile_pic) }}
          style={styles.composerAvatar}
        />
        <TextInput
          testID="feed-composer-input"
          accessibilityLabel="Post text"
          style={styles.composerInput}
          placeholder={`What's happening, ${user?.first_name || 'friend'}?`}
          placeholderTextColor={colors.textLight}
          value={composerText}
          onChangeText={setComposerText}
          maxLength={280}
          multiline
        />
      </View>

      {/* Selected Image Preview */}
      {selectedImage && (
        <View style={styles.previewWrap}>
          <Image source={{ uri: selectedImage }} style={styles.previewImg} />
          <TouchableOpacity
            style={styles.removeImgBtn}
            onPress={() => setSelectedImage(null)}
          >
            <Ionicons name="close" size={16} color="#ffffff" />
          </TouchableOpacity>
        </View>
      )}

      {/* Expandable Poll Section */}
      {showPoll && (
        <View style={styles.pollBox}>
          <View style={styles.pollHeader}>
            <Text style={styles.pollTitle}>Create an Interactive Poll</Text>
            <TouchableOpacity onPress={() => setShowPoll(false)}>
              <Ionicons name="close-circle" size={18} color={colors.textLight} />
            </TouchableOpacity>
          </View>
          <TextInput
            style={styles.pollInput}
            placeholder="Ask a question..."
            placeholderTextColor={colors.textLight}
            value={pollQuestion}
            onChangeText={setPollQuestion}
          />
          {pollOptions.map((opt, idx) => (
            <TextInput
              key={idx}
              style={styles.pollOptInput}
              placeholder={`Option ${idx + 1}`}
              placeholderTextColor={colors.textLight}
              value={opt}
              onChangeText={(txt) => {
                const n = [...pollOptions];
                n[idx] = txt;
                setPollOptions(n);
              }}
            />
          ))}
          {pollOptions.length < 4 && (
            <TouchableOpacity
              onPress={() => setPollOptions([...pollOptions, ''])}
              style={styles.addOptBtn}
            >
              <Text style={styles.addOptText}>+ Add another option</Text>
            </TouchableOpacity>
          )}
        </View>
      )}

      {/* Emoji Picker Popover */}
      {showEmojiPicker && (
        <View style={styles.emojiPicker}>
          <View style={styles.emojiGrid}>
            {EMOJI_LIST.map((emoji, idx) => (
              <TouchableOpacity
                key={idx}
                style={styles.emojiBtn}
                onPress={() => setComposerText(prev => prev + emoji)}
              >
                <Text style={styles.emojiText}>{emoji}</Text>
              </TouchableOpacity>
            ))}
          </View>
        </View>
      )}

      {/* Composer Action Bar (Photo, Emoji, Poll, Counter, Post) */}
      <View style={styles.composerActions}>
        <View style={styles.leftActions}>
          <TouchableOpacity
            testID="feed-composer-photo"
            accessibilityRole="button"
            style={[styles.actionBtn, selectedImage && styles.actionBtnActive]}
            onPress={pickImage}
          >
            <Ionicons name="image-outline" size={18} color={colors.primary} />
            <Text style={styles.actionBtnText}>Photo</Text>
          </TouchableOpacity>

          <TouchableOpacity
            testID="feed-composer-emoji"
            accessibilityRole="button"
            style={[styles.actionBtn, showEmojiPicker && styles.actionBtnActive]}
            onPress={() => setShowEmojiPicker(!showEmojiPicker)}
          >
            <Ionicons name="happy-outline" size={18} color="#f59e0b" />
            <Text style={styles.actionBtnText}>Emoji</Text>
          </TouchableOpacity>

          <TouchableOpacity
            testID="feed-composer-poll"
            accessibilityRole="button"
            style={[styles.actionBtn, showPoll && styles.actionBtnActive]}
            onPress={() => setShowPoll(!showPoll)}
          >
            <Ionicons name="bar-chart-outline" size={18} color={colors.secondary} />
            <Text style={styles.actionBtnText}>Poll</Text>
          </TouchableOpacity>
        </View>

        <View style={styles.rightActions}>
          <Text
            testID="feed-composer-counter"
            style={[styles.charCount, composerText.length > 250 && { color: colors.warning }]}
          >
            {composerText.length}/280
          </Text>

          <TouchableOpacity
            testID="feed-post-submit"
            accessibilityRole="button"
            accessibilityLabel="Publish post"
            style={[styles.postBtn, isPosting && styles.postBtnDisabled]}
            disabled={isPosting}
            onPress={handlePublishPost}
          >
            {isPosting ? (
              <ActivityIndicator size="small" color="#0f172a" />
            ) : (
              <>
                <Ionicons name="send" size={14} color="#0f172a" style={{ marginRight: 4 }} />
                <Text style={styles.postBtnText}>Post</Text>
              </>
            )}
          </TouchableOpacity>
        </View>
      </View>
    </View>
  );

  const renderTrendingSection = () => {
    if (trends.length === 0) return null;

    return (
      <View style={styles.trendsCard}>
        <View style={styles.trendsHeader}>
          <Ionicons name="flash" size={15} color="#f59e0b" />
          <Text style={styles.trendsTitle}>⚡ Trending Topics</Text>
        </View>
        <ScrollView
          horizontal
          showsHorizontalScrollIndicator={false}
          contentContainerStyle={styles.trendsScroll}
        >
          <TouchableOpacity
            style={[styles.tagChip, selectedTag === null && styles.tagChipActive]}
            onPress={() => handleSelectTag(null)}
          >
            <Text style={[styles.tagChipText, selectedTag === null && styles.tagChipTextActive]}>
              All Posts
            </Text>
          </TouchableOpacity>

          {trends.map((t, idx) => {
            const isSelected = selectedTag === t.word;
            return (
              <TouchableOpacity
                key={idx}
                style={[styles.tagChip, isSelected && styles.tagChipActive]}
                onPress={() => handleSelectTag(isSelected ? null : t.word)}
              >
                <Text style={[styles.tagChipText, isSelected && styles.tagChipTextActive]}>
                  #{t.word}
                </Text>
                <Text style={[styles.tagChipCount, isSelected && styles.tagChipCountActive]}>
                  {t.count}
                </Text>
              </TouchableOpacity>
            );
          })}
        </ScrollView>
      </View>
    );
  };

  return (
    <View style={styles.container}>
      {/* Top Header Bar */}
      <View style={styles.headerBar}>
        <View style={styles.brandRow}>
          <Text style={styles.brandName}>hapifyMe</Text>
          <View style={styles.versionBadge}>
            <Text style={styles.versionText}>v2.0</Text>
          </View>
        </View>

        <View style={styles.headerIcons}>
          <TouchableOpacity
            testID="feed-header-search"
            accessibilityRole="button"
            accessibilityLabel="Search"
            style={styles.headerIconBtn}
            onPress={() => navigation.navigate('SearchTab')}
          >
            <Ionicons name="search" size={20} color={colors.text} />
          </TouchableOpacity>

          <TouchableOpacity
            testID="feed-header-saved"
            accessibilityRole="button"
            accessibilityLabel="Saved posts"
            style={styles.headerIconBtn}
            onPress={() => navigation.navigate('SavedPosts')}
          >
            <Ionicons name="bookmark-outline" size={20} color={colors.text} />
          </TouchableOpacity>

          <TouchableOpacity
            testID="feed-header-settings"
            accessibilityRole="button"
            accessibilityLabel="Settings"
            style={styles.headerIconBtn}
            onPress={() => navigation.navigate('Settings')}
          >
            <Ionicons name="settings-outline" size={20} color={colors.text} />
          </TouchableOpacity>
        </View>
      </View>

      {/* Main Feed with Composer and Trending as ListHeader */}
      {isLoading && posts.length === 0 ? (
        <View style={styles.centerLoading}>
          <ActivityIndicator size="large" color={colors.primary} />
          <Text style={styles.loadingText}>Loading timeline...</Text>
        </View>
      ) : (
        <FlatList
          testID="feed-list"
          data={posts}
          keyExtractor={(item) => item.id.toString()}
          ListHeaderComponent={
            <View>
              {renderComposer()}
              {renderTrendingSection()}
            </View>
          }
          renderItem={({ item }) => (
            <PostCard
              post={item}
              onPress={() => navigation.navigate('PostDetail', { postId: item.id })}
              onCommentPress={() => navigation.navigate('PostDetail', { postId: item.id })}
              onTagPress={(tag) => handleSelectTag(tag)}
            />
          )}
          contentContainerStyle={{ paddingBottom: 30 }}
          refreshControl={
            <RefreshControl
              refreshing={isRefreshing}
              onRefresh={handleRefresh}
              tintColor={colors.primary}
              colors={[colors.primary]}
            />
          }
          onEndReached={handleLoadMore}
          onEndReachedThreshold={0.5}
          ListEmptyComponent={
            <View style={styles.emptyContainer}>
              <Ionicons name="newspaper-outline" size={54} color={colors.textLight} />
              <Text style={styles.emptyTitle}>
                {selectedTag ? `No posts under #${selectedTag}` : 'No Posts Yet'}
              </Text>
              <Text style={styles.emptySubtitle}>Be the first to share something with friends!</Text>
            </View>
          }
        />
      )}
    </View>
  );
};

const styles = StyleSheet.create({
  container: {
    flex: 1,
    backgroundColor: colors.background,
  },
  headerBar: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    paddingHorizontal: 16,
    paddingTop: 14,
    paddingBottom: 12,
    backgroundColor: colors.cardBackground,
    borderBottomWidth: 1,
    borderBottomColor: colors.borderSubtle,
  },
  brandRow: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 6,
  },
  brandName: {
    color: colors.text,
    fontSize: 22,
    fontWeight: '800',
    letterSpacing: -0.5,
  },
  versionBadge: {
    backgroundColor: 'rgba(56, 189, 248, 0.15)',
    paddingHorizontal: 6,
    paddingVertical: 2,
    borderRadius: 6,
  },
  versionText: {
    color: colors.primary,
    fontSize: 10,
    fontWeight: '800',
  },
  headerIcons: {
    flexDirection: 'row',
    gap: 8,
  },
  headerIconBtn: {
    backgroundColor: colors.inputBackground,
    padding: 8,
    borderRadius: 8,
    borderWidth: 1,
    borderColor: colors.borderSubtle,
  },
  composerCard: {
    backgroundColor: colors.cardBackground,
    borderRadius: 16,
    padding: 16,
    marginHorizontal: 16,
    marginTop: 14,
    marginBottom: 10,
    borderWidth: 1,
    borderColor: colors.cardBorder,
  },
  composerHeader: {
    flexDirection: 'row',
    alignItems: 'flex-start',
    gap: 12,
  },
  composerAvatar: {
    width: 44,
    height: 44,
    borderRadius: 22,
    backgroundColor: colors.borderSubtle,
  },
  composerInput: {
    flex: 1,
    color: colors.text,
    fontSize: 15,
    minHeight: 60,
    textAlignVertical: 'top',
    paddingTop: 4,
  },
  previewWrap: {
    position: 'relative',
    marginTop: 12,
    borderRadius: 10,
    overflow: 'hidden',
  },
  previewImg: {
    width: '100%',
    height: 180,
    borderRadius: 10,
  },
  removeImgBtn: {
    position: 'absolute',
    top: 8,
    right: 8,
    backgroundColor: 'rgba(0,0,0,0.6)',
    width: 26,
    height: 26,
    borderRadius: 13,
    justifyContent: 'center',
    alignItems: 'center',
  },
  pollBox: {
    backgroundColor: colors.inputBackground,
    borderRadius: 10,
    padding: 12,
    marginTop: 12,
    borderWidth: 1,
    borderColor: colors.borderSubtle,
  },
  pollHeader: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    marginBottom: 8,
  },
  pollTitle: {
    color: colors.text,
    fontSize: 14,
    fontWeight: '700',
  },
  pollInput: {
    backgroundColor: colors.cardBackground,
    color: colors.text,
    borderRadius: 6,
    padding: 8,
    fontSize: 13,
    marginBottom: 8,
    borderWidth: 1,
    borderColor: colors.borderSubtle,
  },
  pollOptInput: {
    backgroundColor: colors.cardBackground,
    color: colors.text,
    borderRadius: 6,
    padding: 8,
    fontSize: 13,
    marginBottom: 6,
    borderWidth: 1,
    borderColor: colors.borderSubtle,
  },
  addOptBtn: {
    alignItems: 'center',
    paddingVertical: 6,
  },
  addOptText: {
    color: colors.primary,
    fontSize: 13,
    fontWeight: '600',
  },
  emojiPicker: {
    backgroundColor: colors.inputBackground,
    borderRadius: 10,
    padding: 10,
    marginTop: 10,
    borderWidth: 1,
    borderColor: colors.borderSubtle,
  },
  emojiGrid: {
    flexDirection: 'row',
    flexWrap: 'wrap',
    justifyContent: 'space-between',
  },
  emojiBtn: {
    width: '12%',
    paddingVertical: 6,
    alignItems: 'center',
    justifyContent: 'center',
  },
  emojiText: {
    fontSize: 20,
  },
  composerActions: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    marginTop: 12,
    paddingTop: 10,
    borderTopWidth: 1,
    borderTopColor: colors.borderSubtle,
  },
  leftActions: {
    flexDirection: 'row',
    gap: 8,
  },
  actionBtn: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: colors.inputBackground,
    paddingHorizontal: 10,
    paddingVertical: 6,
    borderRadius: 8,
    borderWidth: 1,
    borderColor: colors.borderSubtle,
    gap: 4,
  },
  actionBtnActive: {
    borderColor: colors.primary,
    backgroundColor: 'rgba(56, 189, 248, 0.1)',
  },
  actionBtnText: {
    color: colors.text,
    fontSize: 12,
    fontWeight: '600',
  },
  rightActions: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 10,
  },
  charCount: {
    color: colors.textLight,
    fontSize: 12,
  },
  postBtn: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: colors.primary,
    paddingHorizontal: 16,
    paddingVertical: 8,
    borderRadius: 8,
  },
  postBtnDisabled: {
    opacity: 0.6,
  },
  postBtnText: {
    color: '#0f172a',
    fontSize: 13,
    fontWeight: '800',
  },
  trendsCard: {
    backgroundColor: colors.cardBackground,
    borderRadius: 14,
    paddingVertical: 10,
    marginHorizontal: 16,
    marginBottom: 12,
    borderWidth: 1,
    borderColor: colors.borderSubtle,
  },
  trendsHeader: {
    flexDirection: 'row',
    alignItems: 'center',
    paddingHorizontal: 14,
    marginBottom: 8,
    gap: 6,
  },
  trendsTitle: {
    color: colors.textMuted,
    fontSize: 12,
    fontWeight: '800',
    textTransform: 'uppercase',
    letterSpacing: 0.5,
  },
  trendsScroll: {
    paddingHorizontal: 14,
    gap: 8,
  },
  tagChip: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: colors.inputBackground,
    paddingHorizontal: 12,
    paddingVertical: 6,
    borderRadius: 16,
    borderWidth: 1,
    borderColor: colors.borderSubtle,
    gap: 6,
  },
  tagChipActive: {
    backgroundColor: colors.primary,
    borderColor: colors.primary,
  },
  tagChipText: {
    color: colors.textMuted,
    fontSize: 13,
    fontWeight: '600',
  },
  tagChipTextActive: {
    color: '#0f172a',
    fontWeight: '800',
  },
  tagChipCount: {
    color: colors.textLight,
    fontSize: 11,
  },
  tagChipCountActive: {
    color: '#0f172a',
  },
  centerLoading: {
    flex: 1,
    justifyContent: 'center',
    alignItems: 'center',
  },
  loadingText: {
    color: colors.textMuted,
    fontSize: 14,
    marginTop: 12,
  },
  emptyContainer: {
    paddingTop: 60,
    alignItems: 'center',
    paddingHorizontal: 32,
  },
  emptyTitle: {
    color: colors.text,
    fontSize: 17,
    fontWeight: '700',
    marginTop: 16,
  },
  emptySubtitle: {
    color: colors.textMuted,
    fontSize: 14,
    textAlign: 'center',
    marginTop: 6,
  },
});
